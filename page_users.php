<?php
require_login();
$db = admin_db();

$rows = $db->query('SELECT id, ime, email, telefon, tip_korisnika, created_at FROM users ORDER BY id DESC')->fetchAll();

layout_header('Korisnici', 'users');
?>
<h2>Korisnici (<?= count($rows) ?>)</h2>
<div class="card">
  <table>
    <tr><th>ID</th><th>Ime</th><th>Email</th><th>Telefon</th><th>Tip</th><th>Registrovan</th></tr>
    <?php foreach ($rows as $u): ?>
    <tr>
      <td><?= (int)$u['id'] ?></td>
      <td><strong><?= h($u['ime']) ?></strong></td>
      <td><?= h($u['email']) ?></td>
      <td><?= h($u['telefon'] ?? '—') ?></td>
      <td><span class="badge <?= $u['tip_korisnika']==='dostavljac'?'b-amber':'b-blue' ?>"><?= h($u['tip_korisnika']) ?></span></td>
      <td class="muted"><?= h($u['created_at']) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php layout_footer();
