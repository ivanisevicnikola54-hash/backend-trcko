<?php
/* ============================================================
   login.php — prijava korisnika
   ============================================================ */
require __DIR__ . '/db.php';

// Preflight (CORS) -> samo izađi
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['success' => false, 'message' => 'Dozvoljen je samo POST zahtev.'], 405);
}

// Anti-brute-force: max 10 pokušaja prijave u minuti po IP
rate_limit('login', 10, 60);

$in = get_input();

$email    = trim($in['email']        ?? '');
$password = (string)($in['password'] ?? '');

if ($email === '' || $password === '') {
    json_out(['success' => false, 'message' => 'Email i lozinka su obavezni.'], 400);
}

// ---- Nađi korisnika ----
$stmt = $pdo->prepare('SELECT id, ime, email, password, telefon, tip_korisnika, phone_verified FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

// ---- Ista poruka za pogrešan email ILI lozinku ----
if (!$user || !password_verify($password, $user['password'])) {
    json_out(['success' => false, 'message' => 'Pogrešan email ili lozinka.'], 401);
}

// ---- Skloni lozinku iz odgovora ----
unset($user['password']);
$user['id'] = (int)$user['id'];
$user['phone_verified'] = (bool)$user['phone_verified'];

// ---- Kreiraj sesiju (ne poništava prijave na drugim uređajima) ----
$token = create_session($pdo, $user['id']);

json_out([
    'success' => true,
    'message' => 'Uspešna prijava.',
    'token'   => $token,
    'user'    => $user,
]);
