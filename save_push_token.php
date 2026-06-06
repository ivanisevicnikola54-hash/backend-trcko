<?php
/* ============================================================
   save_push_token.php — sačuvaj FCM push token korisnika (zaštićeno)
   ============================================================ */
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['success' => false, 'message' => 'Dozvoljen je samo POST zahtev.'], 405);
}

$me = auth_user($pdo);
$in = get_input();
$pushToken = trim($in['pushToken'] ?? $in['push_token'] ?? '');

if ($pushToken === '') {
    json_out(['success' => false, 'message' => 'Nedostaje pushToken.'], 400);
}

$pdo->prepare('UPDATE users SET push_token = ? WHERE id = ?')->execute([$pushToken, $me['id']]);

json_out(['success' => true, 'message' => 'Push token sačuvan.']);
