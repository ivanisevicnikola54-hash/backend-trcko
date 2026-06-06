<?php
/* ============================================================
   create_order.php — kreiranje porudžbine (zaštićeno tokenom)
   SIGURNOST: server SAM računa cenu iz menu_items (ne veruje klijentu),
   proverava minimalnu porudžbinu i da li restoran prima porudžbine.
   ============================================================ */
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['success' => false, 'message' => 'Dozvoljen je samo POST zahtev.'], 405);
}

const FREE_DELIVERY_THRESHOLD = 1500;

$me = auth_user($pdo);
rate_limit('create_order', 20, 300, $me['id']);   // max 20 porudžbina / 5 min po korisniku
$in = get_input();

$adresa   = in_str($in, 'adresa', 255);
$napomena = in_str($in, 'napomena', 255);
$nacin    = in_str($in, 'paymentMethod', 20, $in['nacin_placanja'] ?? 'cash');
$restId   = isset($in['restId']) ? (int)$in['restId'] : 0;
$eta      = in_str($in, 'eta', 40, '25-35 min');
$items    = $in['items'] ?? [];
$promo    = strtoupper(in_str($in, 'promoCode', 20));
$clubFreeDelivery = !empty($in['clubFreeDelivery']);

if ($adresa === '') {
    json_out(['success' => false, 'message' => 'Adresa za dostavu je obavezna.'], 400);
}
if (!is_array($items) || count($items) === 0) {
    json_out(['success' => false, 'message' => 'Korpa je prazna.'], 400);
}
if (count($items) > 50) {
    json_out(['success' => false, 'message' => 'Previše stavki u jednoj porudžbini.'], 400);
}
if (!in_array($nacin, ['cash', 'card', 'online'], true)) $nacin = 'cash';

// ---- Restoran (autoritativni podaci iz baze) ----
$rest = null;
if ($restId > 0) {
    $rs = $pdo->prepare('SELECT id, name, icon, min_order, delivery, is_open, aktivan FROM restaurants WHERE id = ? LIMIT 1');
    $rs->execute([$restId]);
    $rest = $rs->fetch();
    if ($rest && (!$rest['is_open'] || !$rest['aktivan'])) {
        json_out(['success' => false, 'message' => 'Restoran trenutno ne prima porudžbine.'], 409);
    }
}

// ---- Izračunaj cenu iz baze (po id-u stavke) ----
$subtotal = 0.0;
$finalItems = [];
foreach ($items as $item) {
    $id  = isset($item['id']) ? (int)$item['id'] : 0;
    $qty = max(1, (int)($item['qty'] ?? $item['kolicina'] ?? 1));
    $price = null; $name = trim($item['name'] ?? $item['naziv'] ?? '');

    if ($id > 0) {
        $ms = $pdo->prepare('SELECT name, price FROM menu_items WHERE id = ? AND aktivan = 1 LIMIT 1');
        $ms->execute([$id]);
        if ($row = $ms->fetch()) { $price = (float)$row['price']; $name = $row['name']; }
    }
    // Fallback na klijentsku cenu samo ako stavka nije u bazi (npr. stari katalog)
    if ($price === null) $price = (float)($item['price'] ?? $item['cena'] ?? 0);
    if ($name === '') continue;

    $subtotal += $price * $qty;
    $finalItems[] = ['naziv' => $name, 'cena' => $price, 'kolicina' => $qty];
}

if (count($finalItems) === 0) {
    json_out(['success' => false, 'message' => 'Korpa je prazna.'], 400);
}

// ---- Minimalna porudžbina ----
if ($rest && $subtotal < (float)$rest['min_order']) {
    json_out(['success' => false, 'message' => 'Minimalna porudžbina je ' . (int)$rest['min_order'] . ' din.'], 409);
}

// ---- Dostava (server odlučuje) ----
$baseDelivery = $rest ? (int)$rest['delivery'] : 150;
$deliveryFee = ($subtotal >= FREE_DELIVERY_THRESHOLD || $clubFreeDelivery) ? 0 : $baseDelivery;

// ---- Promo kod (validacija na serveru) ----
$discount = 0.0;
if ($promo === 'TRCKO10') $discount = round($subtotal * 0.10);

$total = $subtotal + $deliveryFee - $discount;
if ($total < 0) $total = 0;

$restName = $rest ? $rest['name'] : in_str($in, 'restName', 150);
$restIcon = $rest ? $rest['icon'] : in_str($in, 'restIcon', 16);

// ---- Dedupe: ista porudžbina (isti kupac+iznos) u zadnjih 15s -> odbij duplikat ----
$dup = $pdo->prepare(
    "SELECT id FROM orders
     WHERE kupac_id = ? AND ukupno = ? AND created_at > DATE_SUB(NOW(), INTERVAL 15 SECOND)
     ORDER BY id DESC LIMIT 1"
);
$dup->execute([$me['id'], $total]);
if ($existingId = $dup->fetchColumn()) {
    json_out([
        'success' => true,
        'message' => 'Porudžbina je već primljena.',
        'order'   => order_to_app($pdo, (int)$existingId),
    ], 200);
}

// ---- Upis ----
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        'INSERT INTO orders
           (kupac_id, adresa, napomena, ukupno, dostava, nacin_placanja,
            restoran_id, restoran_naziv, restoran_icon, eta, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $me['id'], $adresa, $napomena, $total, $deliveryFee, $nacin,
        $restId ?: null, $restName, $restIcon, $eta, 'primljeno',
    ]);
    $orderId = (int)$pdo->lastInsertId();

    $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, naziv, cena, kolicina) VALUES (?, ?, ?, ?)');
    foreach ($finalItems as $fi) {
        $itemStmt->execute([$orderId, $fi['naziv'], $fi['cena'], $fi['kolicina']]);
    }
    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('create_order: ' . $e->getMessage());
    json_out(['success' => false, 'message' => 'Greška pri čuvanju porudžbine.'], 500);
}

json_out([
    'success' => true,
    'message' => 'Porudžbina je primljena.',
    'order'   => order_to_app($pdo, $orderId),
], 201);
