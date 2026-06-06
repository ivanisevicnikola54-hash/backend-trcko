<?php
require_login();
$db = admin_db();

$restId = (int)($_GET['rest'] ?? 0);
if (!$restId) { header('Location: index.php?page=restaurants'); exit; }

// Toggle / brisanje stavke
if (($_GET['toggle'] ?? '') !== '') {
    require_csrf();
    $db->prepare('UPDATE menu_items SET aktivan = 1 - aktivan WHERE id = ?')->execute([(int)$_GET['toggle']]);
    header('Location: index.php?page=menu&rest=' . $restId); exit;
}
if (($_GET['del'] ?? '') !== '') {
    require_csrf();
    $db->prepare('DELETE FROM menu_items WHERE id = ?')->execute([(int)$_GET['del']]);
    header('Location: index.php?page=menu&rest=' . $restId); exit;
}

$rstmt = $db->prepare('SELECT * FROM restaurants WHERE id = ?');
$rstmt->execute([$restId]);
$rest = $rstmt->fetch();
if (!$rest) { header('Location: index.php?page=restaurants'); exit; }

$items = $db->prepare('SELECT * FROM menu_items WHERE rest_id = ? ORDER BY category, name');
$items->execute([$restId]);
$rows = $items->fetchAll();

layout_header('Meni: ' . $rest['name'], 'restaurants');
?>
<h2><?= $rest['icon'] ?> Meni — <?= h($rest['name']) ?>
  <span style="float:right">
    <a href="index.php?page=menu_edit&rest=<?= $restId ?>" class="btn">+ Nova stavka</a>
    <a href="index.php?page=restaurants" class="btn gray">← Restorani</a>
  </span>
</h2>
<div class="card">
  <?php if (!$rows): ?><p class="muted">Nema stavki. Dodaj prvu.</p><?php else: ?>
  <table>
    <tr><th>ID</th><th>Naziv</th><th>Kategorija</th><th>Cena</th><th>Hit</th><th>Status</th><th></th></tr>
    <?php foreach ($rows as $m): ?>
    <tr>
      <td><?= (int)$m['id'] ?></td>
      <td><?= $m['icon'] ?> <strong><?= h($m['name']) ?></strong><br><span class="muted"><?= h($m['descr']) ?></span></td>
      <td><?= h($m['category']) ?></td>
      <td><?= (int)$m['price'] ?> din</td>
      <td><?= $m['hit'] ? '🔥' : '' ?></td>
      <td><span class="badge <?= $m['aktivan']?'b-green':'b-gray' ?>"><?= $m['aktivan']?'aktivan':'sakriven' ?></span></td>
      <td style="white-space:nowrap">
        <a class="btn sm gray" href="index.php?page=menu_edit&rest=<?= $restId ?>&id=<?= (int)$m['id'] ?>">Izmeni</a>
        <a class="btn sm <?= $m['aktivan']?'red':'green' ?>" href="index.php?page=menu&rest=<?= $restId ?>&toggle=<?= (int)$m['id'] ?>&csrf=<?= csrf_token() ?>"><?= $m['aktivan']?'Sakrij':'Prikaži' ?></a>
        <a class="btn sm red" href="index.php?page=menu&rest=<?= $restId ?>&del=<?= (int)$m['id'] ?>&csrf=<?= csrf_token() ?>" onclick="return confirm('Obrisati stavku?')">🗑</a>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
<?php layout_footer();
