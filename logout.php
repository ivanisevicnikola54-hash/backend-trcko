<?php
/* ============================================================
   logout.php — odjava: briše trenutnu sesiju na serveru
   ============================================================ */
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$token = get_bearer_token();
if ($token !== '') {
    $pdo->prepare('DELETE FROM sessions WHERE token = ?')->execute([$token]);
    // očisti i stari token ako se poklapa
    $pdo->prepare('UPDATE users SET token = NULL WHERE token = ?')->execute([$token]);
}

json_out(['success' => true, 'message' => 'Odjavljeni ste.']);
