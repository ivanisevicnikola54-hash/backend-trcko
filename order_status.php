<?php
/* ============================================================
   order_status.php — promena statusa porudžbine (zaštićeno)
   Dozvole:
   - kupac: može da otkaže SVOJU porudžbinu (dok nije u dostavi)
   - dostavljač: menja status porudžbine koju je preuzeo
   ============================================================ */
require __DIR__ . '/db.php';
require __DIR__ . '/fcm.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['success' => false, 'message' => 'Dozvoljen je samo POST zahtev.'], 405);
}

$me = auth_user($pdo);
rate_limit('order_status', 60, 60, $me['id']);
$in = get_input();

$orderId   = (int)($in['orderId'] ?? $in['id'] ?? 0);
$appStatus = trim($in['status'] ?? '');

if (!$orderId || $appStatus === '') {
    json_out(['success' => false, 'message' => 'Nedostaje orderId ili status.'], 400);
}

$dbStatus = status_app_to_db($appStatus);
if ($dbStatus === null) {
    json_out(['success' => false, 'message' => 'Nepoznat status.'], 400);
}

// Učitaj porudžbinu
$stmt = $pdo->prepare('SELECT kupac_id, dostavljac_id, status FROM orders WHERE id = ? LIMIT 1');
$stmt->execute([$orderId]);
$order = $stmt->fetch();
if (!$order) {
    json_out(['success' => false, 'message' => 'Porudžbina ne postoji.'], 404);
}

// Provera dozvola
$isKupac      = ((int)$order['kupac_id'] === $me['id']);
$isDostavljac = ($me['tip_korisnika'] === 'dostavljac');

if ($isKupac && $dbStatus === 'otkazano') {
    if (in_array($order['status'], ['u_dostavi', 'dostavljeno'], true)) {
        json_out(['success' => false, 'message' => 'Porudžbina se više ne može otkazati.'], 409);
    }
    // dozvoljeno
} elseif ($isDostavljac && (int)$order['dostavljac_id'] === $me['id']) {
    // dostavljač menja status svoje preuzete porudžbine — dozvoljeno
} else {
    json_out(['success' => false, 'message' => 'Nemate dozvolu za ovu izmenu.'], 403);
}

$upd = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
$upd->execute([$dbStatus, $orderId]);

// Obavesti kupca push notifikacijom (ako je konfigurisano)
$msgMap = [
    'priprema'    => ['Porudžbina se priprema 👨‍🍳', 'Restoran je počeo da priprema tvoju porudžbinu.'],
    'u_dostavi'   => ['Trčko je krenuo 🛵',          'Tvoja porudžbina je na putu do tebe!'],
    'dostavljeno' => ['Dostavljeno ✅',               'Prijatno! Hvala što koristiš Trčko.'],
    'otkazano'    => ['Porudžbina otkazana',          'Tvoja porudžbina je otkazana.'],
];
if (isset($msgMap[$dbStatus])) {
    fcm_send_to_user($pdo, (int)$order['kupac_id'], $msgMap[$dbStatus][0], $msgMap[$dbStatus][1], [
        'orderId' => (string)$orderId, 'status' => $appStatus, 'type' => 'order_status',
    ]);
}

json_out([
    'success' => true,
    'message' => 'Status je ažuriran.',
    'order'   => order_to_app($pdo, $orderId),
]);
