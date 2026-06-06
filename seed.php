<?php
/* ============================================================
   seed.php — puni restaurants i menu_items iz seed_data.json
   Pokreni jednom (CLI ili u browseru). Idempotentno (upsert).
   ============================================================ */
require __DIR__ . '/db.php';

$jsonPath = __DIR__ . '/seed_data.json';
if (!file_exists($jsonPath)) {
    json_out(['success' => false, 'message' => 'seed_data.json ne postoji.'], 500);
}
$data = json_decode(file_get_contents($jsonPath), true);
if (!$data || !isset($data['restaurants'])) {
    json_out(['success' => false, 'message' => 'Neispravan seed_data.json.'], 500);
}

$rStmt = $pdo->prepare(
    'INSERT INTO restaurants
       (id, city, name, cat, rating, reviews, time, delivery, min_order, icon, img, promo, tags, addr, is_open, distance)
     VALUES
       (:id, :city, :name, :cat, :rating, :reviews, :time, :delivery, :min_order, :icon, :img, :promo, :tags, :addr, :is_open, :distance)
     ON DUPLICATE KEY UPDATE
       city=VALUES(city), name=VALUES(name), cat=VALUES(cat), rating=VALUES(rating), reviews=VALUES(reviews),
       time=VALUES(time), delivery=VALUES(delivery), min_order=VALUES(min_order), icon=VALUES(icon),
       img=VALUES(img), promo=VALUES(promo), tags=VALUES(tags), addr=VALUES(addr),
       is_open=VALUES(is_open), distance=VALUES(distance)'
);

$mStmt = $pdo->prepare(
    'INSERT INTO menu_items
       (id, rest_id, name, descr, price, icon, img, hit, cal, category)
     VALUES
       (:id, :rest_id, :name, :descr, :price, :icon, :img, :hit, :cal, :category)
     ON DUPLICATE KEY UPDATE
       rest_id=VALUES(rest_id), name=VALUES(name), descr=VALUES(descr), price=VALUES(price),
       icon=VALUES(icon), img=VALUES(img), hit=VALUES(hit), cal=VALUES(cal), category=VALUES(category)'
);

$nr = 0; $nm = 0;
$pdo->beginTransaction();
foreach ($data['restaurants'] as $r) {
    $rStmt->execute([
        ':id'        => (int)$r['id'],
        ':city'      => $r['city'] ?? '',
        ':name'      => $r['name'] ?? '',
        ':cat'       => $r['cat'] ?? 'restaurant',
        ':rating'    => (float)($r['rating'] ?? 0),
        ':reviews'   => (int)($r['reviews'] ?? 0),
        ':time'      => $r['time'] ?? '',
        ':delivery'  => (int)($r['delivery'] ?? 0),
        ':min_order' => (int)($r['minOrder'] ?? 0),
        ':icon'      => $r['icon'] ?? '',
        ':img'       => $r['img'] ?? '',
        ':promo'     => $r['promo'] ?? null,
        ':tags'      => json_encode($r['tags'] ?? [], JSON_UNESCAPED_UNICODE),
        ':addr'      => $r['addr'] ?? '',
        ':is_open'   => !empty($r['isOpen']) ? 1 : 0,
        ':distance'  => $r['distance'] ?? '',
    ]);
    $nr++;
}
foreach ($data['menus'] as $restId => $items) {
    foreach ($items as $m) {
        $mStmt->execute([
            ':id'       => (int)$m['id'],
            ':rest_id'  => (int)$restId,
            ':name'     => $m['name'] ?? '',
            ':descr'    => $m['desc'] ?? '',
            ':price'    => (int)($m['price'] ?? 0),
            ':icon'     => $m['icon'] ?? '',
            ':img'      => $m['img'] ?? '',
            ':hit'      => !empty($m['hit']) ? 1 : 0,
            ':cal'      => (int)($m['cal'] ?? 0),
            ':category' => $m['category'] ?? '',
        ]);
        $nm++;
    }
}
$pdo->commit();

json_out(['success' => true, 'message' => "Uneto: $nr restorana, $nm stavki menija."]);
