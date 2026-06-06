<?php
function layout_header(string $title, string $active = ''): void {
    $nav = [
        'dashboard'   => 'Pregled',
        'restaurants' => 'Restorani',
        'orders'      => 'Porudžbine',
        'users'       => 'Korisnici',
    ];
    ?><!doctype html>
<html lang="sr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · Trčko Admin</title>
<style>
  * { box-sizing: border-box; }
  body { margin:0; font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; background:#F4F6FB; color:#14223B; }
  header.top { background:linear-gradient(90deg,#0E63B3,#1B86D8); color:#fff; padding:14px 20px; display:flex; align-items:center; gap:16px; }
  header.top h1 { font-size:18px; margin:0; font-weight:800; }
  nav { display:flex; gap:6px; margin-left:auto; flex-wrap:wrap; }
  nav a { color:#fff; text-decoration:none; padding:7px 14px; border-radius:10px; font-weight:600; font-size:14px; opacity:.85; }
  nav a.active, nav a:hover { background:rgba(255,255,255,.2); opacity:1; }
  nav a.logout { background:rgba(0,0,0,.15); }
  .wrap { max-width:1100px; margin:24px auto; padding:0 16px; }
  .card { background:#fff; border-radius:16px; padding:20px; box-shadow:0 2px 10px rgba(20,34,59,.06); margin-bottom:20px; }
  h2 { margin:0 0 16px; font-size:20px; }
  table { width:100%; border-collapse:collapse; font-size:14px; }
  th, td { text-align:left; padding:10px 8px; border-bottom:1px solid #eef1f6; }
  th { color:#64748b; font-weight:700; font-size:12px; text-transform:uppercase; }
  tr:hover td { background:#f8fafc; }
  .btn { display:inline-block; background:#0E63B3; color:#fff; border:none; padding:8px 14px; border-radius:10px; font-weight:700; cursor:pointer; text-decoration:none; font-size:14px; }
  .btn.sm { padding:5px 10px; font-size:13px; }
  .btn.gray { background:#e2e8f0; color:#14223B; }
  .btn.red { background:#FF3B3B; }
  .btn.green { background:#16A75C; }
  input, select, textarea { width:100%; padding:9px 12px; border:1.5px solid #e2e8f0; border-radius:10px; font-size:14px; font-family:inherit; }
  label { display:block; font-size:13px; font-weight:600; margin:10px 0 4px; color:#475569; }
  .grid2 { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
  .badge { display:inline-block; padding:3px 9px; border-radius:20px; font-size:12px; font-weight:700; }
  .b-blue{background:#0E63B322;color:#0E63B3;} .b-green{background:#16A75C22;color:#16A75C;}
  .b-red{background:#FF3B3B22;color:#FF3B3B;} .b-amber{background:#f59e0b22;color:#b45309;} .b-gray{background:#e2e8f0;color:#475569;}
  .stat { display:flex; gap:16px; flex-wrap:wrap; }
  .stat .box { flex:1; min-width:140px; background:#fff; border-radius:14px; padding:18px; box-shadow:0 2px 10px rgba(20,34,59,.06); }
  .stat .box .n { font-size:28px; font-weight:900; color:#0E63B3; }
  .stat .box .l { color:#64748b; font-size:13px; margin-top:2px; }
  .muted { color:#94a3b8; font-size:13px; }
  .msg { padding:12px 16px; border-radius:10px; margin-bottom:16px; font-weight:600; }
  .msg.ok { background:#16A75C18; color:#0f7a43; } .msg.err { background:#FF3B3B18; color:#c81e1e; }
</style>
</head>
<body>
<header class="top">
  <h1>🛵 Trčko Admin</h1>
  <nav>
    <?php foreach ($nav as $key => $lbl): ?>
      <a href="index.php?page=<?= $key ?>" class="<?= $active === $key ? 'active' : '' ?>"><?= $lbl ?></a>
    <?php endforeach; ?>
    <a href="index.php?action=logout" class="logout">Odjava</a>
  </nav>
</header>
<div class="wrap">
<?php
}

function layout_footer(): void {
    echo "</div></body></html>";
}
