<?php
/* ============================================================
   addresses.php — adrese korisnika (zaštićeno tokenom)
   action: list (default) | add | delete | default
   ============================================================ */
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$me = auth_user($pdo);
$in = get_input();
$action = $_GET['action'] ?? $in['action'] ?? 'list';

switch ($action) {
    case 'add': {
        $label   = in_str($in, 'label', 60, 'Adresa');
        $address = in_str($in, 'address', 255);
        $isDef   = !empty($in['isDefault']);
        if ($address === '') {
            json_out(['success' => false, 'message' => 'Adresa je obavezna.'], 400);
        }
        // Maksimalno 20 adresa po korisniku
        $cnt = $pdo->prepare('SELECT COUNT(*) FROM addresses WHERE user_id = ?');
        $cnt->execute([$me['id']]);
        if ((int)$cnt->fetchColumn() >= 20) {
            json_out(['success' => false, 'message' => 'Dostigli ste maksimalan broj adresa.'], 409);
        }
        // Ako je prva adresa korisnika -> automatski glavna
        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM addresses WHERE user_id = ?');
        $cntStmt->execute([$me['id']]);
        if ((int)$cntStmt->fetchColumn() === 0) $isDef = true;

        if ($isDef) {
            $pdo->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = ?')->execute([$me['id']]);
        }
        $pdo->prepare('INSERT INTO addresses (user_id, label, address, is_default) VALUES (?, ?, ?, ?)')
            ->execute([$me['id'], $label !== '' ? $label : 'Adresa', $address, $isDef ? 1 : 0]);
        break;
    }
    case 'delete': {
        $id = (int)($in['id'] ?? 0);
        if (!$id) json_out(['success' => false, 'message' => 'Nedostaje id.'], 400);
        // Da li je obrisana bila glavna?
        $was = $pdo->prepare('SELECT is_default FROM addresses WHERE id = ? AND user_id = ?');
        $was->execute([$id, $me['id']]);
        $wasDef = (bool)$was->fetchColumn();
        $pdo->prepare('DELETE FROM addresses WHERE id = ? AND user_id = ?')->execute([$id, $me['id']]);
        // Ako smo obrisali glavnu, postavi najstariju preostalu kao glavnu
        if ($wasDef) {
            $next = $pdo->prepare('SELECT id FROM addresses WHERE user_id = ? ORDER BY id ASC LIMIT 1');
            $next->execute([$me['id']]);
            $nid = $next->fetchColumn();
            if ($nid) $pdo->prepare('UPDATE addresses SET is_default = 1 WHERE id = ?')->execute([$nid]);
        }
        break;
    }
    case 'default': {
        $id = (int)($in['id'] ?? 0);
        if (!$id) json_out(['success' => false, 'message' => 'Nedostaje id.'], 400);
        $pdo->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = ?')->execute([$me['id']]);
        $pdo->prepare('UPDATE addresses SET is_default = 1 WHERE id = ? AND user_id = ?')->execute([$id, $me['id']]);
        break;
    }
    case 'list':
    default:
        break;
}

json_out(['success' => true, 'addresses' => addresses_for($pdo, $me['id'])]);
