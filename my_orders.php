<?php
/* ============================================================
   my_orders.php — porudžbine ulogovanog korisnika (zaštićeno)
   Kupac vidi svoje porudžbine; dostavljač vidi one koje je preuzeo.
   ============================================================ */
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$me = auth_user($pdo);

if ($me['tip_korisnika'] === 'dostavljac') {
    $stmt = $pdo->prepare('SELECT id FROM orders WHERE dostavljac_id = ? ORDER BY id DESC');
    $stmt->execute([$me['id']]);
} else {
    $stmt = $pdo->prepare('SELECT id FROM orders WHERE kupac_id = ? ORDER BY id DESC');
    $stmt->execute([$me['id']]);
}

$orders = [];
foreach ($stmt->fetchAll() as $row) {
    $o = order_to_app($pdo, (int)$row['id']);
    if ($o) $orders[] = $o;
}

json_out(['success' => true, 'orders' => $orders]);
