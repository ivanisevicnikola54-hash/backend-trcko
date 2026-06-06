<?php
/* ============================================================
   google_auth.php — prijava preko Google-a (Firebase)
   App pošalje email+ime (verifikovano kod Google-a). Mi nađemo
   ili kreiramo korisnika i vratimo token za našu sesiju.
   ============================================================ */
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['success' => false, 'message' => 'Dozvoljen je samo POST zahtev.'], 405);
}

rate_limit('google_auth', 15, 60);

$in = get_input();
$email   = trim($in['email'] ?? '');
$ime     = trim($in['ime'] ?? $in['name'] ?? '');
$telefon = trim($in['telefon'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_out(['success' => false, 'message' => 'Neispravan email iz Google naloga.'], 400);
}
if ($ime === '') $ime = explode('@', $email)[0];

// Nađi postojećeg korisnika
$stmt = $pdo->prepare('SELECT id, ime, email, telefon, tip_korisnika, phone_verified FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    // Kreiraj nalog (Google korisnici nemaju lozinku — stavi nasumičan hash)
    $randomHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    $ins = $pdo->prepare('INSERT INTO users (ime, email, password, telefon, tip_korisnika) VALUES (?, ?, ?, ?, ?)');
    $ins->execute([$ime, $email, $randomHash, null, 'kupac']);
    $id = (int)$pdo->lastInsertId();
    $user = ['id' => $id, 'ime' => $ime, 'email' => $email, 'telefon' => null, 'tip_korisnika' => 'kupac', 'phone_verified' => 0];
}

$user['id'] = (int)$user['id'];
$user['phone_verified'] = (bool)$user['phone_verified'];

// Sesija
$token = create_session($pdo, $user['id']);

json_out([
    'success' => true,
    'message' => 'Uspešna prijava (Google).',
    'token'   => $token,
    'user'    => $user,
]);
