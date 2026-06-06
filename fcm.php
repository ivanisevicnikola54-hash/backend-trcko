<?php
/* ============================================================
   fcm.php — slanje push notifikacija preko FCM HTTP v1 (besplatno)
   Zahteva: service_account.json (skini iz Firebase konzole:
     Project settings -> Service accounts -> Generate new private key)
   Stavi ga kao: C:\xampp\htdocs\trcko\service_account.json
   Ako fajl ne postoji, funkcije tiho ne rade ništa.
   ============================================================ */

define('FCM_SA_PATH',    __DIR__ . '/service_account.json');
define('FCM_TOKEN_CACHE', __DIR__ . '/.fcm_token_cache.json');

/** Base64 URL-safe enkodiranje */
function fcm_b64url($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/** Nabavi OAuth2 access token (sa keširanjem do isteka) */
function fcm_access_token(array $sa) {
    // Keš
    if (file_exists(FCM_TOKEN_CACHE)) {
        $c = json_decode(@file_get_contents(FCM_TOKEN_CACHE), true);
        if (is_array($c) && !empty($c['access_token']) && ($c['exp'] ?? 0) > time() + 60) {
            return $c['access_token'];
        }
    }

    $now = time();
    $header = ['alg' => 'RS256', 'typ' => 'JWT'];
    $claims = [
        'iss'   => $sa['client_email'],
        'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud'   => $sa['token_uri'] ?? 'https://oauth2.googleapis.com/token',
        'iat'   => $now,
        'exp'   => $now + 3600,
    ];
    $jwtUnsigned = fcm_b64url(json_encode($header)) . '.' . fcm_b64url(json_encode($claims));

    $signature = '';
    if (!openssl_sign($jwtUnsigned, $signature, $sa['private_key'], 'SHA256')) {
        return null;
    }
    $jwt = $jwtUnsigned . '.' . fcm_b64url($signature);

    // Razmeni JWT za access token
    $ch = curl_init($claims['aud']);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS     => http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => $jwt,
        ]),
        CURLOPT_TIMEOUT        => 15,
    ]);
    $resp = curl_exec($ch);
    curl_close($ch);
    $json = json_decode($resp, true);
    if (empty($json['access_token'])) return null;

    @file_put_contents(FCM_TOKEN_CACHE, json_encode([
        'access_token' => $json['access_token'],
        'exp'          => $now + (int)($json['expires_in'] ?? 3600),
    ]));
    return $json['access_token'];
}

/**
 * Pošalji push na jedan FCM token.
 * @return bool da li je poslato (false ako nije konfigurisano ili greška)
 */
function fcm_send_to_token($deviceToken, $title, $body, array $data = []) {
    if ($deviceToken === '' || !file_exists(FCM_SA_PATH)) return false;

    $sa = json_decode(@file_get_contents(FCM_SA_PATH), true);
    if (!is_array($sa) || empty($sa['client_email']) || empty($sa['private_key']) || empty($sa['project_id'])) {
        return false;
    }

    $accessToken = fcm_access_token($sa);
    if (!$accessToken) return false;

    // FCM zahteva da su sve "data" vrednosti stringovi
    $strData = [];
    foreach ($data as $k => $v) $strData[(string)$k] = (string)$v;

    $message = [
        'message' => [
            'token'        => $deviceToken,
            'notification' => ['title' => $title, 'body' => $body],
            'data'         => $strData,
            'android'      => ['priority' => 'HIGH'],
        ],
    ];

    $url = 'https://fcm.googleapis.com/v1/projects/' . $sa['project_id'] . '/messages:send';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS     => json_encode($message, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT        => 15,
    ]);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return $code >= 200 && $code < 300;
}

/** Pošalji push korisniku po ID-u (učita push_token iz baze) */
function fcm_send_to_user($pdo, $userId, $title, $body, array $data = []) {
    $stmt = $pdo->prepare('SELECT push_token FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $token = $stmt->fetchColumn();
    if (!$token) return false;
    return fcm_send_to_token($token, $title, $body, $data);
}
