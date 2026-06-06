<?php
require_login();
$db = admin_db();
$msg = '';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Snimi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $f = $_POST;
    $tags = array_values(array_filter(array_map('trim', explode(',', $f['tags'] ?? ''))));
    $params = [
        'city'      => trim($f['city'] ?? ''),
        'name'      => trim($f['name'] ?? ''),
        'cat'       => trim($f['cat'] ?? 'restaurant'),
        'rating'    => (float)($f['rating'] ?? 0),
        'reviews'   => (int)($f['reviews'] ?? 0),
        'time'      => trim($f['time'] ?? ''),
        'delivery'  => (int)($f['delivery'] ?? 0),
        'min_order' => (int)($f['min_order'] ?? 0),
        'icon'      => trim($f['icon'] ?? ''),
        'img'       => trim($f['img'] ?? ''),
        'promo'     => trim($f['promo'] ?? '') ?: null,
        'tags'      => json_encode($tags, JSON_UNESCAPED_UNICODE),
        'addr'      => trim($f['addr'] ?? ''),
        'distance'  => trim($f['distance'] ?? ''),
    ];
    $editId = (int)($f['id'] ?? 0);
    if ($editId > 0) {
        $params['id'] = $editId;
        $db->prepare('UPDATE restaurants SET city=:city,name=:name,cat=:cat,rating=:rating,reviews=:reviews,
            time=:time,delivery=:delivery,min_order=:min_order,icon=:icon,img=:img,promo=:promo,tags=:tags,
            addr=:addr,distance=:distance WHERE id=:id')->execute($params);
        $msg = 'Sačuvano.';
        $id = $editId;
    } else {
        $newId = (int)$db->query('SELECT COALESCE(MAX(id),0)+1 FROM restaurants')->fetchColumn();
        $params['id'] = $newId;
        $db->prepare('INSERT INTO restaurants (id,city,name,cat,rating,reviews,time,delivery,min_order,icon,img,promo,tags,addr,distance,is_open,aktivan)
            VALUES (:id,:city,:name,:cat,:rating,:reviews,:time,:delivery,:min_order,:icon,:img,:promo,:tags,:addr,:distance,1,1)')->execute($params);
        header('Location: index.php?page=restaurant_edit&id=' . $newId . '&saved=1'); exit;
    }
}

// Učitaj za izmenu
$r = ['id'=>0,'city'=>'cuprija','name'=>'','cat'=>'restaurant','rating'=>4.5,'reviews'=>0,'time'=>'25-40',
      'delivery'=>0,'min_order'=>800,'icon'=>'🍽️','img'=>'','promo'=>'','tags'=>'[]','addr'=>'','distance'=>''];
if ($id > 0) {
    $stmt = $db->prepare('SELECT * FROM restaurants WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if ($found) $r = $found;
}
if (($_GET['saved'] ?? '') === '1') $msg = 'Restoran kreiran.';
$tagsStr = implode(', ', json_decode($r['tags'] ?: '[]', true) ?: []);
$cats = ['restaurant'=>'Restoran','fastFood'=>'Brza hrana','cafe'=>'Kafić','bakery'=>'Pekara','healthy'=>'Zdrava hrana'];
$cityIds = ['cuprija','mladenovac','paracin','palanka','plana','sopot','odzaci'];

layout_header($id ? 'Izmena restorana' : 'Novi restoran', 'restaurants');
?>
<h2><?= $id ? 'Izmena: '.h($r['name']) : 'Novi restoran' ?> <a href="index.php?page=restaurants" class="btn gray" style="float:right">← Nazad</a></h2>
<?php if ($msg): ?><div class="msg ok"><?= h($msg) ?></div><?php endif; ?>
<div class="card">
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
    <div class="grid2">
      <div><label>Naziv</label><input name="name" value="<?= h($r['name']) ?>" required></div>
      <div><label>Ikonica (emoji)</label><input name="icon" value="<?= h($r['icon']) ?>"></div>
      <div><label>Grad</label><select name="city"><?php foreach ($cityIds as $c): ?><option value="<?= $c ?>" <?= $r['city']===$c?'selected':'' ?>><?= $c ?></option><?php endforeach; ?></select></div>
      <div><label>Kategorija</label><select name="cat"><?php foreach ($cats as $k=>$v): ?><option value="<?= $k ?>" <?= $r['cat']===$k?'selected':'' ?>><?= $v ?></option><?php endforeach; ?></select></div>
      <div><label>Ocena (npr. 4.7)</label><input name="rating" value="<?= h($r['rating']) ?>"></div>
      <div><label>Broj recenzija</label><input name="reviews" value="<?= h($r['reviews']) ?>"></div>
      <div><label>Vreme dostave (npr. 25-40)</label><input name="time" value="<?= h($r['time']) ?>"></div>
      <div><label>Cena dostave (din, 0 = gratis)</label><input name="delivery" value="<?= h($r['delivery']) ?>"></div>
      <div><label>Min. porudžbina (din)</label><input name="min_order" value="<?= h($r['min_order']) ?>"></div>
      <div><label>Udaljenost (npr. 0.9km)</label><input name="distance" value="<?= h($r['distance']) ?>"></div>
      <div><label>Promo (npr. −15%, ostavi prazno ako nema)</label><input name="promo" value="<?= h($r['promo']) ?>"></div>
      <div><label>Tagovi (zarezom: Pizza, Pasta)</label><input name="tags" value="<?= h($tagsStr) ?>"></div>
    </div>
    <label>Adresa</label><input name="addr" value="<?= h($r['addr']) ?>">
    <label>Slika (URL)</label><input name="img" value="<?= h($r['img']) ?>">
    <div style="margin-top:18px"><button class="btn" type="submit">💾 Sačuvaj</button></div>
  </form>
</div>
<?php layout_footer();
