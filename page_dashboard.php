<?php
require_login();
$db = admin_db();

$stat = [
    'restorani'   => $db->query('SELECT COUNT(*) FROM restaurants')->fetchColumn(),
    'meni'        => $db->query('SELECT COUNT(*) FROM menu_items')->fetchColumn(),
    'korisnici'   => $db->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'porudzbine'  => $db->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'aktivne'     => $db->query("SELECT COUNT(*) FROM orders WHERE status IN ('primljeno','priprema','u_dostavi')")->fetchColumn(),
    'promet'      => $db->query("SELECT COALESCE(SUM(ukupno),0) FROM orders WHERE status='dostavljeno'")->fetchColumn(),
];
$recent = $db->query('SELECT o.id, o.restoran_naziv, o.ukupno, o.status, o.created_at, u.ime
                      FROM orders o LEFT JOIN users u ON u.id=o.kupac_id
                      ORDER BY o.id DESC LIMIT 8')->fetchAll();

$badge = [
    'primljeno'=>'b-blue','priprema'=>'b-amber','u_dostavi'=>'b-amber','dostavljeno'=>'b-green','otkazano'=>'b-red'
];

layout_header('Pregled', 'dashboard');
?>
<h2>Pregled</h2>
<div class="stat">
  <div class="box"><div class="n"><?= (int)$stat['restorani'] ?></div><div class="l">Restorana</div></div>
  <div class="box"><div class="n"><?= (int)$stat['meni'] ?></div><div class="l">Stavki menija</div></div>
  <div class="box"><div class="n"><?= (int)$stat['korisnici'] ?></div><div class="l">Korisnika</div></div>
  <div class="box"><div class="n"><?= (int)$stat['porudzbine'] ?></div><div class="l">Porudžbina (ukupno)</div></div>
  <div class="box"><div class="n"><?= (int)$stat['aktivne'] ?></div><div class="l">Aktivnih porudžbina</div></div>
  <div class="box"><div class="n"><?= number_format((float)$stat['promet'],0,',','.') ?></div><div class="l">Promet (dostavljeno, din)</div></div>
</div>

<div class="card">
  <h2>Poslednje porudžbine</h2>
  <?php if (!$recent): ?>
    <p class="muted">Još nema porudžbina.</p>
  <?php else: ?>
  <table>
    <tr><th>#</th><th>Kupac</th><th>Restoran</th><th>Iznos</th><th>Status</th><th>Vreme</th></tr>
    <?php foreach ($recent as $o): ?>
    <tr>
      <td>#<?= (int)$o['id'] ?></td>
      <td><?= h($o['ime'] ?? '—') ?></td>
      <td><?= h($o['restoran_naziv']) ?></td>
      <td><?= number_format((float)$o['ukupno'],0,',','.') ?> din</td>
      <td><span class="badge <?= $badge[$o['status']] ?? 'b-gray' ?>"><?= h($o['status']) ?></span></td>
      <td class="muted"><?= h($o['created_at']) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
<?php layout_footer();
