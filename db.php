<?php
/* ============================================================
   db.php — PDO konekcija + CORS + helperi za Trčko API
   ============================================================ */

// ---- Sigurnost: ne prikazuj greške korisniku, samo loguj ----
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/php_errors.log');

// ---- CORS i tip odgovora ----
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Max-Age: 86400');
header('Content-Type: application/json; charset=utf-8');

// ---- Sigurnosna zaglavlja ----
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('X-XSS-Protection: 1; mode=block');
header_remove('X-Powered-By');

// ---- Zaštita: odbij preveliko telo zahteva (max 256 KB) ----
if (isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 262144) {
    http_response_code(413);
    echo json_encode(['success' => false, 'message' => 'Zahtev je prevelik.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Da li je odgovor već poslat (za globalne handlere)
$GLOBALS['__resp_sent'] = false;

// ---- Helper: pošalji JSON i izađi ----
function json_out($data, $code = 200) {
    $GLOBALS['__resp_sent'] = true;
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// ---- Globalna mreža za hvatanje grešaka: UVEK vrati čist JSON, nikad HTML/stack ----
set_exception_handler(function ($e) {
    error_log('Uncaught: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!$GLOBALS['__resp_sent']) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Došlo je do greške na serveru.'], JSON_UNESCAPED_UNICODE);
    }
});
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true) && !$GLOBALS['__resp_sent']) {
        error_log('Fatal: ' . $err['message'] . ' @ ' . $err['file'] . ':' . $err['line']);
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Došlo je do greške na serveru.'], JSON_UNESCAPED_UNICODE);
    }
});

// ---- Klijentska IP adresa ----
function client_ip() {
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// ----------------------------------------------------------------
//  RATE LIMIT (fajl-bazirano): ograniči broj zahteva po IP+ključu.
//  Vrati true ako je dozvoljeno; ako je prekoračeno -> 429 i izlaz.
// ----------------------------------------------------------------
function rate_limit($key, $maxAttempts = 10, $windowSeconds = 60, $extra = '') {
    $dir = sys_get_temp_dir() . '/trcko_rl';
    if (!is_dir($dir)) @mkdir($dir, 0777, true);

    // Povremeno (1%) očisti stare fajlove da se direktorijum ne gomila
    if (random_int(1, 100) === 1) {
        foreach (glob($dir . '/*.json') ?: [] as $f) {
            if (@filemtime($f) < time() - 3600) @unlink($f);
        }
    }

    $file = $dir . '/' . md5($key . '|' . client_ip() . '|' . $extra) . '.json';
    $now = time();

    $fp = @fopen($file, 'c+');
    if (!$fp) return true; // ako ne možemo da zaključamo, ne blokiraj funkcionalnost
    flock($fp, LOCK_EX);
    $raw = stream_get_contents($fp);
    $hits = $raw ? (json_decode($raw, true) ?: []) : [];
    $hits = array_values(array_filter($hits, fn($t) => $t > $now - $windowSeconds));

    if (count($hits) >= $maxAttempts) {
        flock($fp, LOCK_UN); fclose($fp);
        json_out(['success' => false, 'message' => 'Previše pokušaja. Sačekaj malo pa probaj ponovo.'], 429);
    }
    $hits[] = $now;
    ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode($hits));
    flock($fp, LOCK_UN); fclose($fp);
    return true;
}

// ----------------------------------------------------------------
//  VALIDATORI ULAZA
// ----------------------------------------------------------------
// Pročitaj string iz ulaza sa trim-om i ograničenjem dužine.
function in_str($in, $key, $maxLen = 255, $default = '') {
    $v = trim((string)($in[$key] ?? $default));
    if (mb_strlen($v) > $maxLen) $v = mb_substr($v, 0, $maxLen);
    return $v;
}
// Ceo broj u zadatim granicama.
function clamp_int($v, $min, $max, $default = 0) {
    if (!is_numeric($v)) return $default;
    $n = (int)$v;
    return max($min, min($max, $n));
}

// ---- Helper: pročitaj ulaz (JSON telo ILI $_POST) ----
function get_input() {
    $raw = file_get_contents('php://input');
    if ($raw !== false && $raw !== '') {
        $json = json_decode($raw, true);
        if (is_array($json)) {
            return $json;
        }
    }
    return $_POST;
}

// ---- Konfiguracija baze (XAMPP default) ----
$DB_HOST = '127.0.0.1';
$DB_NAME = 'trcko_db';
$DB_USER = 'root';
$DB_PASS = '';

// ---- PDO konekcija ----
try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log('DB connect error: ' . $e->getMessage());
    json_out([
        'success' => false,
        'message' => 'Greška u konekciji sa bazom.',
    ], 500);
}

// ============================================================
//  AUTH HELPERI (token-based)
// ============================================================

// ---- Generiši nasumičan token (64 hex karaktera) ----
function gen_token() {
    return bin2hex(random_bytes(32));
}

// ---- Normalizuj srpski broj telefona; vrati normalizovan ili null ako nevažeći ----
function normalize_phone($raw) {
    $t = preg_replace('/[^\d+]/', '', (string)$raw);   // samo cifre i +
    if (strpos($t, '00381') === 0) $t = '+' . substr($t, 2);   // 00381->+381
    if (!preg_match('/^(\+381|0)\d{8,9}$/', $t)) return null;
    return $t;
}

// ---- Kreiraj NOVU sesiju za korisnika i vrati token ----
//      (ne poništava postojeće sesije -> radi na više uređaja)
function create_session($pdo, $userId) {
    $token = gen_token();
    $pdo->prepare('INSERT INTO sessions (user_id, token) VALUES (?, ?)')->execute([$userId, $token]);
    return $token;
}

// ---- Pročitaj "Authorization: Bearer <token>" iz zaglavlja ----
function get_bearer_token() {
    $hdr = '';
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $hdr = $_SERVER['HTTP_AUTHORIZATION'];
    } elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $hdr = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    } elseif (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        foreach ($headers as $k => $v) {
            if (strtolower($k) === 'authorization') { $hdr = $v; break; }
        }
    }
    if (preg_match('/Bearer\s+(.+)$/i', trim($hdr), $m)) {
        return trim($m[1]);
    }
    // Fallback: token u telu zahteva (ako zaglavlje ne prođe kroz proxy)
    $in = get_input();
    if (!empty($in['token'])) return trim($in['token']);
    return '';
}

// Koliko dana sesija važi bez aktivnosti
const SESSION_TTL_DAYS = 90;

// ---- Povremeno počisti istekle sesije i stare OTP kodove ----
function gc_maybe($pdo) {
    if (random_int(1, 50) !== 1) return; // ~2% zahteva
    try {
        $pdo->exec('DELETE FROM sessions WHERE last_seen < DATE_SUB(NOW(), INTERVAL ' . SESSION_TTL_DAYS . ' DAY)');
        $pdo->exec('DELETE FROM phone_verifications WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
    } catch (Throwable $e) { /* tiho */ }
}

// ---- Vrati ulogovanog korisnika ILI prekini sa 401 ----
function auth_user($pdo) {
    $token = get_bearer_token();
    if ($token === '') {
        json_out(['success' => false, 'message' => 'Niste prijavljeni (nedostaje token).'], 401);
    }
    // Format tokena mora da bude validan (64 hex) — odbij smeće rano
    if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
        json_out(['success' => false, 'message' => 'Sesija je istekla. Prijavite se ponovo.'], 401);
    }

    // 1) Nova šema: tabela sesija (sa istekom po neaktivnosti)
    $stmt = $pdo->prepare(
        'SELECT u.id, u.ime, u.email, u.telefon, u.tip_korisnika
         FROM sessions s JOIN users u ON u.id = s.user_id
         WHERE s.token = ? AND s.last_seen > DATE_SUB(NOW(), INTERVAL ' . SESSION_TTL_DAYS . ' DAY)
         LIMIT 1'
    );
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    // 2) Fallback: stari token u users.token (da se postojeće prijave ne polome)
    if (!$user) {
        $stmt = $pdo->prepare('SELECT id, ime, email, telefon, tip_korisnika FROM users WHERE token = ? LIMIT 1');
        $stmt->execute([$token]);
        $user = $stmt->fetch();
    }

    if (!$user) {
        json_out(['success' => false, 'message' => 'Sesija je istekla. Prijavite se ponovo.'], 401);
    }
    $user['id'] = (int)$user['id'];
    // osveži last_seen (tiho) + povremeni GC
    $pdo->prepare('UPDATE sessions SET last_seen = NOW() WHERE token = ?')->execute([$token]);
    gc_maybe($pdo);
    return $user;
}

// ============================================================
//  STATUS MAPIRANJE (baza <-> aplikacija)
// ============================================================
// Baza koristi srpske enum vrednosti, app koristi engleske ključeve.

function status_db_to_app($db) {
    $map = [
        'primljeno'   => 'received',
        'priprema'    => 'preparing',
        'u_dostavi'   => 'onTheWay',
        'dostavljeno' => 'delivered',
        'otkazano'    => 'cancelled',
    ];
    return $map[$db] ?? 'received';
}

function status_app_to_db($app) {
    $map = [
        'received'  => 'primljeno',
        'preparing' => 'priprema',
        'onTheWay'  => 'u_dostavi',
        'delivered' => 'dostavljeno',
        'cancelled' => 'otkazano',
    ];
    return $map[$app] ?? null;
}

// ---- Učitaj jednu porudžbinu u obliku koji aplikacija očekuje ----
function order_to_app($pdo, $orderId) {
    $o = $pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
    $o->execute([$orderId]);
    $row = $o->fetch();
    if (!$row) return null;

    $it = $pdo->prepare('SELECT id, naziv, cena, kolicina FROM order_items WHERE order_id = ?');
    $it->execute([$orderId]);
    $items = [];
    foreach ($it->fetchAll() as $i) {
        $items[] = [
            'id'    => (int)$i['id'],
            'name'  => $i['naziv'],
            'price' => (float)$i['cena'],
            'qty'   => (int)$i['kolicina'],
            'icon'  => '',
            'img'   => '',
        ];
    }

    return [
        'id'            => (string)$row['id'],
        'restId'        => $row['restoran_id'] !== null ? (int)$row['restoran_id'] : 0,
        'restName'      => $row['restoran_naziv'],
        'restIcon'      => $row['restoran_icon'],
        'items'         => $items,
        'total'         => (float)$row['ukupno'],
        'deliveryFee'   => (float)$row['dostava'],
        'status'        => status_db_to_app($row['status']),
        'date'          => $row['created_at'],
        'eta'           => $row['eta'],
        'paymentMethod' => $row['nacin_placanja'],
        'adresa'        => $row['adresa'],
        'napomena'      => $row['napomena'],
        'kupacId'       => (int)$row['kupac_id'],
        'dostavljacId'  => $row['dostavljac_id'] !== null ? (int)$row['dostavljac_id'] : null,
    ];
}

// ---- Vrati sve adrese korisnika u obliku koji aplikacija očekuje ----
function addresses_for($pdo, $userId) {
    $stmt = $pdo->prepare('SELECT id, label, address, is_default FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id ASC');
    $stmt->execute([$userId]);
    $out = [];
    foreach ($stmt->fetchAll() as $a) {
        $out[] = [
            'id'        => (string)$a['id'],
            'label'     => $a['label'],
            'address'   => $a['address'],
            'isDefault' => (bool)$a['is_default'],
        ];
    }
    return $out;
}
