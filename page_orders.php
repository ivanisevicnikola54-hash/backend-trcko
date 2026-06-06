<?php
require_login();
$db = admin_db();

$statuses = ['primljeno','priprema','u_dostavi','dostavljeno','otkazano'];

// Promena statusa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    require_csrf();
    $st = $_POST['status'];
    if (in_array($st, $statuses, true)) {
        $db->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$st, (int)$_POST['order_id']]);
    }
    header('Location: index.php?page=orders' . (isset($_GET['f']) ? '&f='.urlencode($_GET['f']) : '')); exit;
}

$filter = trim($_GET['f'] ?? '');
if ($filter !== '' && in_array($filter, $statuses, true)) {
    $stmt = $db->prepare('SELECT o.*, u.ime, u.telefon FROM orders o LEFT JOIN users u ON u.id=o.kupac_id WHERE o.status=? ORDER BY o.id DESC');
    $stmt->execute([$filter]);
} else {
    $stmt = $db->query('SELECT o.*, u.ime, u.telefon FROM orders o LEFT JOIN users u ON u.id=o.kupac_id ORDER BY o.id DESC');
}
$rows = $stmt->fetchAll();

// Stavke za svaku
$itemsBy = [];
if ($rows) {
    $ids = array_column($rows, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $is = $db->prepare("SELECT * FROM order_items WHERE order_id IN ($in)");
    $is->execute($ids);
    foreach ($is->fetchAll() as $it) $itemsBy[$it['order_id']][] = $it;
}

$badge = ['primljeno'=>'b-blue','priprema'=>'b-amber','u_dostavi'=>'b-amber','dostavljeno'=>'b-green','otkazano'=>'b-red'];

layout_header('Porudžbine', 'orders');
?>
<h2>Porudžbine</h2>
<div class="card">
  <div style="margin-bottom:14px;display:flex;gap:6px;flex-wrap:wrap">
    <a class="btn sm <?= $filter===''?'':'gray' ?>" href="index.php?page=orders">Sve</a>
    <?php foreach ($statuses as $s): ?>
      <a class="btn sm <?= $filter===$s?'':'gray' ?>" href="index.php?page=orders&f=<?= $s ?>"><?= $s ?></a>
    <?php endforeach; ?>
    <span class="muted" style="margin-left:auto;align-self:center"><?= count($rows) ?> porudžbina</span>
  </div>
  <?php if (!$rows): ?><p class="muted">Nema porudžbina.</p><?php else: ?>
  <table>
    <tr><th>#</th><th>Kupac</th><th>Stavke</th><th>Adresa</th><th>Iznos</th><th>Plaćanje</th><th>Status / Promeni</th><th>Vreme</th></tr>
    <?php foreach ($rows as $o): ?>
    <tr>
      <td>#<?= (int)$o['id'] ?></td>
      <td><?= h($o['ime'] ?? '—') ?><br><span class="muted"><?= h($o['telefon'] ?? '') ?></span></td>
      <td style="max-width:220px">
        <strong><?= h($o['restoran_naziv']) ?></strong><br>
        <?php foreach (($itemsBy[$o['id']] ?? []) as $it): ?>
          <span class="muted"><?= (int)$it['kolicina'] ?>× <?= h($it['naziv']) ?></span><br>
        <?php endforeach; ?>
      </td>
      <td style="max-width:180px"><?= h($o['adresa']) ?><?php if ($o['napomena']): ?><br><span class="muted">📝 <?= h($o['napomena']) ?></span><?php endif; ?></td>
      <td><?= number_format((float)$o['ukupno'],0,',','.') ?> din</td>
      <td><span class="badge b-gray"><?= h($o['nacin_placanja']) ?></span></td>
      <td>
        <span class="badge <?= $badge[$o['status']] ?? 'b-gray' ?>"><?= h($o['status']) ?></span>
        <form method="post" style="margin-top:6px;display:flex;gap:4px">
          <?= csrf_field() ?>
          <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
          <select name="status" style="padding:4px 8px">
            <?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $o['status']===$s?'selected':'' ?>><?= $s ?></option><?php endforeach; ?>
          </select>
          <button class="btn sm" type="submit">OK</button>
        </form>
      </td>
      <td class="muted" style="white-space:nowrap"><?= h($o['created_at']) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
<?php layout_footer();
