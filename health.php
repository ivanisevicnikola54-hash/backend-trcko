<?php
/* ============================================================
   health.php — provera zdravlja servera (DB konekcija)
   GET -> {success, status, db, time}
   ============================================================ */
require __DIR__ . '/db.php';

$dbOk = false;
try {
    $pdo->query('SELECT 1');
    $dbOk = true;
} catch (Throwable $e) {
    $dbOk = false;
}

json_out([
    'success' => $dbOk,
    'status'  => $dbOk ? 'ok' : 'db_error',
    'db'      => $dbOk,
    'time'    => date('c'),
], $dbOk ? 200 : 503);
