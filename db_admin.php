<?php
/* PDO konekcija za admin (bez JSON zaglavlja) + sesija/auth + zaštita */
require_once __DIR__ . '/config.php';

// ---- Sigurnosna zaglavlja za admin (HTML) ----
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header_remove('X-Powered-By');

// ---- Sigurni session cookie pre starta ----
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/trcko/admin',
    'httponly' => true,
    'samesite' => 'Strict',
    'secure'   => $secure,
]);
session_start();

// ---- Idle timeout: auto-odjava posle N minuta neaktivnosti ----
if (!empty($_SESSION['admin_ok'])) {
    $idle = ADMIN_IDLE_MINUTES * 60;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $idle) {
        session_unset();
        session_destroy();
        header('Location: index.php?timeout=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

function admin_db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}

function is_logged_in(): bool {
    return !empty($_SESSION['admin_ok']);
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: index.php');
        exit;
    }
}

function h($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// ---- CSRF zaštita ----
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}
// Proveri CSRF token (iz POST-a ili GET-a). Prekida ako nije validan.
function require_csrf(): void {
    $t = $_POST['csrf'] ?? $_GET['csrf'] ?? '';
    if (!is_string($t) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
        http_response_code(403);
        die('Nevažeći CSRF token. Vrati se nazad i pokušaj ponovo.');
    }
}

// ---- Throttle login pokušaja (fajl-bazirano po IP) ----
function admin_login_throttle(): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $file = sys_get_temp_dir() . '/trcko_admin_login_' . md5($ip) . '.json';
    $now = time();
    $hits = is_file($file) ? (json_decode(@file_get_contents($file), true) ?: []) : [];
    $hits = array_values(array_filter($hits, fn($t) => $t > $now - 300)); // 5 min prozor
    if (count($hits) >= 8) {
        http_response_code(429);
        die('Previše neuspešnih pokušaja prijave. Sačekaj 5 minuta.');
    }
}
function admin_login_record_fail(): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $file = sys_get_temp_dir() . '/trcko_admin_login_' . md5($ip) . '.json';
    $now = time();
    $hits = is_file($file) ? (json_decode(@file_get_contents($file), true) ?: []) : [];
    $hits = array_values(array_filter($hits, fn($t) => $t > $now - 300));
    $hits[] = $now;
    @file_put_contents($file, json_encode($hits));
}
