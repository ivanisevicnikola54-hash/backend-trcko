<?php
/* ============================================================
   menu.php — javni meni jednog restorana
   GET ?rest=60
   ============================================================ */
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$restId = (int)($_GET['rest'] ?? 0);
if (!$restId) {
    json_out(['success' => false, 'message' => 'Nedostaje parametar rest.'], 400);
}

$stmt = $pdo->prepare('SELECT * FROM menu_items WHERE rest_id = ? AND aktivan = 1 ORDER BY hit DESC, id ASC');
$stmt->execute([$restId]);

$items = [];
foreach ($stmt->fetchAll() as $m) {
    $items[] = [
        'id'       => (int)$m['id'],
        'name'     => $m['name'],
        'desc'     => $m['descr'],
        'price'    => (int)$m['price'],
        'icon'     => $m['icon'],
        'img'      => $m['img'],
        'hit'      => (bool)$m['hit'],
        'cal'      => (int)$m['cal'],
        'category' => $m['category'],
    ];
}

json_out(['success' => true, 'menu' => $items]);
