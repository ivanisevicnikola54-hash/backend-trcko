<?php
/* ============================================================
   admin/index.php — login + ruter admin panela
   ============================================================ */
require_once __DIR__ . '/db_admin.php';
require_once __DIR__ . '/layout.php';

// ---- Logout ----
if (($_GET['action'] ?? '') === 'logout') {
    session_destroy();
    header('Location: index.php');
    exit;
}

// ---- Login ----
$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_password'])) {
    admin_login_throttle();
    require_csrf();
    if (password_verify((string)$_POST['admin_password'], ADMIN_PASSWORD_HASH)) {
        session_regenerate_id(true);          // spreči session fixation
        $_SESSION['admin_ok'] = true;
        $_SESSION['last_activity'] = time();
        header('Location: index.php?page=dashboard');
        exit;
    }
    admin_login_record_fail();
    sleep(1); // uspori brute-force pokušaje
    $loginError = 'Pogrešna lozinka.';
}

// ---- Login forma ----
if (!is_logged_in()) {
    ?><!doctype html><html lang="sr"><head><meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1"><title>Trčko Admin — Prijava</title>
    <style>
      body{margin:0;font-family:system-ui,sans-serif;background:linear-gradient(160deg,#0E63B3,#1B86D8);height:100vh;display:flex;align-items:center;justify-content:center;}
      .box{background:#fff;padding:32px;border-radius:20px;box-shadow:0 12px 40px rgba(0,0,0,.2);width:320px;text-align:center;}
      h1{margin:0 0 4px;font-size:22px;color:#14223B;} p{color:#64748b;margin:0 0 20px;font-size:14px;}
      input{width:100%;padding:12px;border:1.5px solid #e2e8f0;border-radius:12px;font-size:15px;box-sizing:border-box;}
      button{width:100%;margin-top:12px;padding:12px;background:#0E63B3;color:#fff;border:none;border-radius:12px;font-weight:800;font-size:15px;cursor:pointer;}
      .err{background:#FF3B3B18;color:#c81e1e;padding:10px;border-radius:10px;margin-bottom:14px;font-size:14px;font-weight:600;}
    </style></head><body>
    <form class="box" method="post">
      <h1>🛵 Trčko Admin</h1><p>Unesi lozinku za pristup</p>
      <?php if ($loginError): ?><div class="err"><?= h($loginError) ?></div><?php endif; ?>
      <?php if (($_GET['timeout'] ?? '') === '1'): ?><div class="err" style="background:#fef3c7;color:#92400e">Sesija je istekla zbog neaktivnosti.</div><?php endif; ?>
      <?= csrf_field() ?>
      <input type="password" name="admin_password" placeholder="Lozinka" autofocus>
      <button type="submit">Prijavi se</button>
    </form></body></html><?php
    exit;
}

// ---- Ruter (prijavljen) ----
$page = $_GET['page'] ?? 'dashboard';
$allowed = ['dashboard', 'restaurants', 'restaurant_edit', 'menu', 'menu_edit', 'orders', 'users'];
if (!in_array($page, $allowed, true)) $page = 'dashboard';

require __DIR__ . "/page_{$page}.php";
