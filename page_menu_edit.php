<?php
require_login();
$db = admin_db();

$restId = (int)($_GET['rest'] ?? 0);
$id = (int)($_GET['id'] ?? 0);
if (!$restId) { header('Location: index.php?page=restaurants'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $f = $_POST;
    $params = [
        'rest_id'  => $restId,
        'name'     => trim($f['name'] ?? ''),
        'descr'    => trim($f['descr'] ?? ''),
        'price'    => (int)($f['price'] ?? 0),
        'icon'     => trim($f['icon'] ?? ''),
        'img'      => trim($f['img'] ?? ''),
        'hit'      => isset($f['hit']) ? 1 : 0,
        'cal'      => (int)($f['cal'] ?? 0),
        'category' => trim($f['category'] ?? ''),
    ];
    $editId = (int)($f['id'] ?? 0);
    if ($editId > 0) {
        $params['id'] = $editId;
        $db->prepare('UPDATE menu_items SET rest_id=:rest_id,name=:name,descr=:descr,price=:price,icon=:icon,
            img=:img,hit=:hit,cal=:cal,category=:category WHERE id=:id')->execute($params);
    } else {
        $newId = (int)$db->query('SELECT COALESCE(MAX(id),0)+1 FROM menu_items')->fetchColumn();
        $params['id'] = $newId;
        $db->prepare('INSERT INTO menu_items (id,rest_id,name,descr,price,icon,img,hit,cal,category,aktivan)
            VALUES (:id,:rest_id,:name,:descr,:price,:icon,:img,:hit,:cal,:category,1)')->execute($params);
    }
    header('Location: index.php?page=menu&rest=' . $restId); exit;
}

$m = ['id'=>0,'name'=>'','descr'=>'','price'=>500,'icon'=>'🍽️','img'=>'','hit'=>0,'cal'=>0,'category'=>'Glavno'];
if ($id > 0) {
    $stmt = $db->prepare('SELECT * FROM menu_items WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if ($found) $m = $found;
}

layout_header($id ? 'Izmena stavke' : 'Nova stavka', 'restaurants');
?>
<h2><?= $id ? 'Izmena stavke' : 'Nova stavka menija' ?> <a href="index.php?page=menu&rest=<?= $restId ?>" class="btn gray" style="float:right">← Nazad</a></h2>
<div class="card">
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
    <div class="grid2">
      <div><label>Naziv</label><input name="name" value="<?= h($m['name']) ?>" required></div>
      <div><label>Ikonica (emoji)</label><input name="icon" value="<?= h($m['icon']) ?>"></div>
      <div><label>Cena (din)</label><input name="price" value="<?= h($m['price']) ?>"></div>
      <div><label>Kategorija</label><input name="category" value="<?= h($m['category']) ?>"></div>
      <div><label>Kalorije</label><input name="cal" value="<?= h($m['cal']) ?>"></div>
      <div style="display:flex;align-items:end;gap:8px;padding-bottom:9px"><label style="margin:0"><input type="checkbox" name="hit" style="width:auto" <?= $m['hit']?'checked':'' ?>> 🔥 Hit (popularno)</label></div>
    </div>
    <label>Opis</label><textarea name="descr" rows="2"><?= h($m['descr']) ?></textarea>
    <label>Slika (URL)</label><input name="img" value="<?= h($m['img']) ?>">
    <div style="margin-top:18px"><button class="btn" type="submit">💾 Sačuvaj</button></div>
  </form>
</div>
<?php layout_footer();
