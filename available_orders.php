<?php
/* ============================================================
   available_orders.php — slobodne porudžbine za dostavljače
   (aktivne, još nedodeljene). Samo za tip 'dostavljac'.
   ============================================================ */
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$me = auth_user($pdo);
if ($me['tip_korisnika'] !== 'dostavljac') {
    json_out(['success' => false, 'message' => 'Samo dostavljači mogu da vide slobodne porudžbine.'], 403);
}

$stmt = $pdo->query(
    "SELECT id FROM orders
     WHERE dostavljac_id IS NULL
       AND status IN ('primljeno','priprema','u_dostavi')
     ORDER BY id ASC"
);

$orders = [];
foreach ($stmt->fetchAll() as $row) {
    $o = order_to_app($pdo, (int)$row['id']);
    if ($o) $orders[] = $o;
}

json_out(['success' => true, 'orders' => $orders]);
