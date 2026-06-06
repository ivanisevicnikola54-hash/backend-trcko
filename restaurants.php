<?php
/* ============================================================
   restaurants.php — javni spisak restorana
   GET ?city=cuprija   (bez city = svi)
   ============================================================ */
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$city = trim($_GET['city'] ?? '');

if ($city !== '') {
    $stmt = $pdo->prepare('SELECT * FROM restaurants WHERE city = ? AND aktivan = 1 ORDER BY rating DESC, reviews DESC');
    $stmt->execute([$city]);
} else {
    $stmt = $pdo->query('SELECT * FROM restaurants WHERE aktivan = 1 ORDER BY rating DESC, reviews DESC');
}

$list = [];
foreach ($stmt->fetchAll() as $r) {
    $list[] = [
        'id'       => (int)$r['id'],
        'name'     => $r['name'],
        'cat'      => $r['cat'],
        'rating'   => (float)$r['rating'],
        'reviews'  => (int)$r['reviews'],
        'time'     => $r['time'],
        'delivery' => (int)$r['delivery'],
        'minOrder' => (int)$r['min_order'],
        'icon'     => $r['icon'],
        'img'      => $r['img'],
        'promo'    => $r['promo'],
        'tags'     => json_decode($r['tags'] ?: '[]', true),
        'addr'     => $r['addr'],
        'isOpen'   => (bool)$r['is_open'],
        'distance' => $r['distance'],
        'city'     => $r['city'],
    ];
}

json_out(['success' => true, 'restaurants' => $list]);
