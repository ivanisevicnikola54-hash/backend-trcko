<?php
/* ============================================================
   send_otp.php — pošalji kod za potvrdu broja telefona (zaštićeno)
   DEMO režim: kod se vraća u odgovoru (i loguje). Za pravi SMS
   zameni deo "DEMO" pozivom ka SMS provajderu / Firebase-u.
   ============================================================ */
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['success' => false, 'message' => 'Dozvoljen je samo POST zahtev.'], 405);
}

// Da li smo u demo režimu (kod se prikazuje u aplikaciji)
const OTP_DEMO = true;

$me = auth_user($pdo);
rate_limit('send_otp', 5, 60);   // max 5 kodova u minuti po IP

$in = get_input();
$phone = normalize_phone($in['phone'] ?? '');
if ($phone === null) {
    json_out(['success' => false, 'message' => 'Unesite ispravan broj telefona (npr. 0601234567).'], 400);
}

// Jedan broj = jedan nalog: ako broj već pripada DRUGOM korisniku -> odbij
$stmt = $pdo->prepare('SELECT id FROM users WHERE telefon = ? AND id <> ? LIMIT 1');
$stmt->execute([$phone, $me['id']]);
if ($stmt->fetch()) {
    json_out(['success' => false, 'message' => 'Ovaj broj je već povezan sa drugim nalogom.'], 409);
}

// Cooldown po broju (nezavisno od IP): max 3 koda u 10 minuta
$cd = $pdo->prepare('SELECT COUNT(*) FROM phone_verifications WHERE phone = ? AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)');
$cd->execute([$phone]);
if ((int)$cd->fetchColumn() >= 3) {
    json_out(['success' => false, 'message' => 'Previše zahteva za ovaj broj. Sačekaj par minuta.'], 429);
}

// Poništi prethodne nepotrošene kodove za ovaj broj (važi samo najnoviji)
$pdo->prepare('UPDATE phone_verifications SET consumed = 1 WHERE phone = ? AND consumed = 0')->execute([$phone]);

// Generiši 6-cifren kod, važi 5 min
$code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$pdo->prepare('INSERT INTO phone_verifications (user_id, phone, code, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 5 MINUTE))')
    ->execute([$me['id'], $phone, $code]);

error_log("OTP za $phone (user {$me['id']}): $code");

$resp = ['success' => true, 'message' => 'Kod je poslat.', 'phone' => $phone];
if (OTP_DEMO) {
    $resp['devCode'] = $code;   // SAMO u demo režimu — ukloni kad ide pravi SMS
    $resp['demo'] = true;
}
json_out($resp);
