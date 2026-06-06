<?php
/* ============================================================
   register.php — registracija korisnika
   ============================================================ */
require __DIR__ . '/db.php';

// Preflight (CORS) -> samo izađi
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['success' => false, 'message' => 'Dozvoljen je samo POST zahtev.'], 405);
}

// Anti-spam: max 6 registracija u minuti po IP
rate_limit('register', 6, 60);

$in = get_input();

$ime      = trim($in['ime']           ?? '');
$email    = trim($in['email']         ?? '');
$password = (string)($in['password']  ?? '');
$telefon  = trim($in['telefon']       ?? '');
$tip      = trim($in['tip_korisnika'] ?? 'kupac');

// ---- Validacija ----
if ($ime === '' || $email === '' || $password === '') {
    json_out(['success' => false, 'message' => 'Ime, email i lozinka su obavezni.'], 400);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_out(['success' => false, 'message' => 'Email adresa nije ispravna.'], 400);
}
// Domen mora stvarno da postoji (ima MX zapis za primanje pošte) -> odbija lažne domene
$domain = substr(strrchr($email, '@'), 1);
if (!$domain || !checkdnsrr($domain, 'MX')) {
    json_out(['success' => false, 'message' => 'Email adresa ne postoji. Unesite pravu email adresu (npr. ime@gmail.com).'], 400);
}
if (mb_strlen($password) < 6) {
    json_out(['success' => false, 'message' => 'Lozinka mora imati najmanje 6 karaktera.'], 400);
}
// Telefon je obavezan i mora biti validan srpski broj (0... ili +381.../00381...)
if ($telefon === '') {
    json_out(['success' => false, 'message' => 'Broj telefona je obavezan.'], 400);
}
$telNorm = normalize_phone($telefon);
if ($telNorm === null) {
    json_out(['success' => false, 'message' => 'Unesite ispravan broj telefona (npr. 0601234567).'], 400);
}
if ($tip !== 'kupac' && $tip !== 'dostavljac') {
    json_out(['success' => false, 'message' => "Tip korisnika mora biti 'kupac' ili 'dostavljac'."], 400);
}

// ---- Da li email već postoji? ----
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    json_out(['success' => false, 'message' => 'Korisnik sa ovom email adresom već postoji.'], 409);
}

// ---- Jedan broj = jedan nalog ----
$stmt = $pdo->prepare('SELECT id FROM users WHERE telefon = ?');
$stmt->execute([$telNorm]);
if ($stmt->fetch()) {
    json_out(['success' => false, 'message' => 'Ovaj broj telefona je već u upotrebi.'], 409);
}

// ---- Heširaj lozinku i upiši ----
$hash = password_hash($password, PASSWORD_DEFAULT);
$telefonVal = $telNorm;

$stmt = $pdo->prepare(
    'INSERT INTO users (ime, email, password, telefon, tip_korisnika) VALUES (?, ?, ?, ?, ?)'
);
$stmt->execute([$ime, $email, $hash, $telefonVal, $tip]);
$id = (int)$pdo->lastInsertId();

// ---- Kreiraj sesiju ----
$token = create_session($pdo, $id);

// ---- Odgovor BEZ lozinke ----
json_out([
    'success' => true,
    'message' => 'Uspešna registracija.',
    'token'   => $token,
    'user' => [
        'id'            => $id,
        'ime'           => $ime,
        'email'         => $email,
        'telefon'       => $telefonVal,
        'tip_korisnika' => $tip,
        'phone_verified'=> false,
    ],
], 201);
