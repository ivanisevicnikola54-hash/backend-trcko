<?php
/* ============================================================
   verify_otp.php — potvrdi kod i veži broj za nalog (zaštićeno)
   ============================================================ */
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['success' => false, 'message' => 'Dozvoljen je samo POST zahtev.'], 405);
}

$me = auth_user($pdo);
rate_limit('verify_otp', 15, 60);

$in = get_input();
$phone = normalize_phone($in['phone'] ?? '');
$code  = preg_replace('/\D/', '', (string)($in['code'] ?? ''));

if ($phone === null) {
    json_out(['success' => false, 'message' => 'Neispravan broj telefona.'], 400);
}
if (strlen($code) !== 6) {
    json_out(['success' => false, 'message' => 'Unesite 6-cifren kod.'], 400);
}

// Nađi poslednji aktivan kod za ovaj broj
$stmt = $pdo->prepare(
    'SELECT id, code, attempts FROM phone_verifications
     WHERE phone = ? AND consumed = 0 AND expires_at > NOW()
     ORDER BY id DESC LIMIT 1'
);
$stmt->execute([$phone]);
$row = $stmt->fetch();

if (!$row) {
    json_out(['success' => false, 'message' => 'Kod je istekao. Zatraži novi.'], 410);
}
if ((int)$row['attempts'] >= 5) {
    json_out(['success' => false, 'message' => 'Previše pokušaja. Zatraži novi kod.'], 429);
}

$pdo->prepare('UPDATE phone_verifications SET attempts = attempts + 1 WHERE id = ?')->execute([$row['id']]);

if (!hash_equals($row['code'], $code)) {
    json_out(['success' => false, 'message' => 'Pogrešan kod.'], 401);
}

// Tačno -> potroši kod i veži broj za nalog
$pdo->prepare('UPDATE phone_verifications SET consumed = 1 WHERE id = ?')->execute([$row['id']]);

try {
    $pdo->prepare('UPDATE users SET telefon = ?, phone_verified = 1 WHERE id = ?')->execute([$phone, $me['id']]);
} catch (PDOException $e) {
    // Duplikat (neko drugi zauzeo broj u međuvremenu)
    json_out(['success' => false, 'message' => 'Ovaj broj je već povezan sa drugim nalogom.'], 409);
}

json_out([
    'success' => true,
    'message' => 'Broj telefona je potvrđen.',
    'user' => [
        'id' => $me['id'], 'ime' => $me['ime'], 'email' => $me['email'],
        'telefon' => $phone, 'tip_korisnika' => $me['tip_korisnika'], 'phone_verified' => true,
    ],
]);
