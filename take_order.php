<?php
/* ============================================================
   take_order.php — dostavljač preuzima (dodeljuje sebi) porudžbinu
   ============================================================ */
require __DIR__ . '/db.php';
require __DIR__ . '/fcm.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['success' => false, 'message' => 'Dozvoljen je samo POST zahtev.'], 405);
}

$me = auth_user($pdo);
if ($me['tip_korisnika'] !== 'dostavljac') {
    json_out(['success' => false, 'message' => 'Samo dostavljači mogu da preuzmu porudžbinu.'], 403);
}
rate_limit('take_order', 60, 60, $me['id']);

$in = get_input();
$orderId = (int)($in['orderId'] ?? $in['id'] ?? 0);
if (!$orderId) {
    json_out(['success' => false, 'message' => 'Nedostaje orderId.'], 400);
}

// Atomično preuzimanje: uspeva samo ako još nije dodeljena (sprečava duplo preuzimanje)
$upd = $pdo->prepare(
    "UPDATE orders SET dostavljac_id = ?, status = 'u_dostavi'
     WHERE id = ? AND dostavljac_id IS NULL
       AND status IN ('primljeno','priprema','u_dostavi')"
);
$upd->execute([$me['id'], $orderId]);

if ($upd->rowCount() === 0) {
    json_out(['success' => false, 'message' => 'Porudžbina je već preuzeta ili ne postoji.'], 409);
}

// Obavesti kupca da je kurir krenuo
$ord = $pdo->prepare('SELECT kupac_id FROM orders WHERE id = ?');
$ord->execute([$orderId]);
$kupacId = (int)$ord->fetchColumn();
if ($kupacId) {
    fcm_send_to_user($pdo, $kupacId, 'Trčko je krenuo 🛵', 'Tvoja porudžbina je na putu do tebe!', [
        'orderId' => (string)$orderId, 'status' => 'onTheWay', 'type' => 'order_status',
    ]);
}

json_out([
    'success' => true,
    'message' => 'Porudžbina je preuzeta.',
    'order'   => order_to_app($pdo, $orderId),
]);
