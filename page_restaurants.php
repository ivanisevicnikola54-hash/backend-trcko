<?php
require_login();
$db = admin_db();
$msg = '';

// Toggle aktivan
if (($_GET['toggle'] ?? '') !== '') {
    require_csrf();
    $id = (int)$_GET['toggle'];
    $db->prepare('UPDATE restaurants SET aktivan = 1 - aktivan WHERE id = ?')->execute([$id]);
    header('Location: index.php?page=restaurants'); exit;
}

$cityFilter = trim($_GET['city'] ?? '');
if ($cityFilter !== '') {
    $stmt = $db->prepare('SELECT * FROM restaurants WHERE city = ? ORDER BY name');
    $stmt->execute([$cityFilter]);
} else {
    $stmt = $db->query('SELECT * FROM restaurants ORDER BY city, name');
}
$rows = $stmt->fetchAll();
$cities = $db->query('SELECT DISTINCT city FROM restaurants ORDER BY city')->fetchAll(PDO::FETCH_COLUMN);

layout_header('Restorani', 'restaurants');
?>
<h2>Restorani <a href="index.php?page=restaurant_edit" class="btn" style="float:right">+ Novi restoran</a></h2>

<div class="card">
  <form method="get" style="display:flex;gap:10px;align-items:center;margin-bottom:14px;">
    <input type="hidden" name="page" value="restaurants">
    <label style="margin:0">Grad:</label>
    <select name="city" onchange="this.form.submit()" style="max-width:240px">
      <option value="">— Svi gradovi —</option>
      <?php foreach ($cities as $c): ?>
        <option value="<?= h($c) ?>" <?= $cityFilter===$c?'selected':'' ?>><?= h($c) ?></option>
      <?php endforeach; ?>
    </select>
    <span class="muted"><?= count($rows) ?> restorana</span>
  </form>
  <table>
    <tr><th>ID</th><th>Naziv</th><th>Grad</th><th>Kat.</th><th>Ocena</th><th>Min.</th><th>Status</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= (int)$r['id'] ?></td>
      <td><?= $r['icon'] ?> <strong><?= h($r['name']) ?></strong></td>
      <td><?= h($r['city']) ?></td>
      <td><?= h($r['cat']) ?></td>
      <td>⭐ <?= h($r['rating']) ?></td>
      <td><?= (int)$r['min_order'] ?></td>
      <td><span class="badge <?= $r['aktivan']?'b-green':'b-gray' ?>"><?= $r['aktivan']?'aktivan':'sakriven' ?></span></td>
      <td style="white-space:nowrap">
        <a class="btn sm" href="index.php?page=menu&rest=<?= (int)$r['id'] ?>">Meni</a>
        <a class="btn sm gray" href="index.php?page=restaurant_edit&id=<?= (int)$r['id'] ?>">Izmeni</a>
        <a class="btn sm <?= $r['aktivan']?'red':'green' ?>" href="index.php?page=restaurants&toggle=<?= (int)$r['id'] ?>&csrf=<?= csrf_token() ?>"><?= $r['aktivan']?'Sakrij':'Prikaži' ?></a>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php layout_footer();
