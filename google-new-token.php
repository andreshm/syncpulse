<?php
// A new Google sign-in for the business listing (hours, services, posts), after the old token was in the code (2026-12-25).
//   "C:\Program Files\PHP\v8.5.12\php.exe" google-new-token.php revoke   1. the old token stops working (the Google tools stop until step 3)
//   "C:\Program Files\PHP\v8.5.12\php.exe" google-new-token.php          2. prints the address to open, signed in as the owner of the listing
//   "C:\Program Files\PHP\v8.5.12\php.exe" google-new-token.php "CODE"   3. CODE = what follows code= in the address bar afterwards; checks it and saves it
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
const DIR = 'D:/websites/_common_scripts/_envx/g-api/';
const BACK = 'https://www.bypia.com/rsrc/gmbg/config.php';
$c = json_decode((string)file_get_contents((glob(DIR . 'client_secret_*.json') ?: [''])[0]), true);
$c = $c['web'] ?? $c['installed'] ?? die("The client file is missing in " . DIR . "\n");

function call(string $url, ?array $post = null, array $headers = []): array
{
    $h = curl_init($url);
    curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => $headers] + ($post ? [CURLOPT_POSTFIELDS => http_build_query($post)] : []));
    $r = curl_exec($h);
    return [curl_getinfo($h, CURLINFO_RESPONSE_CODE), json_decode((string)$r, true) ?: []];
}

$arg = $argv[1] ?? '';
if ($arg === '') {
    echo "Open this address, sign in and accept:\n\nhttps://accounts.google.com/o/oauth2/v2/auth?" . http_build_query(['client_id' => $c['client_id'], 'redirect_uri' => BACK,
        'response_type' => 'code', 'scope' => 'https://www.googleapis.com/auth/business.manage', 'access_type' => 'offline', 'prompt' => 'consent']) . "\n";
} elseif ($arg === 'revoke') {
    [$status, $r] = call('https://oauth2.googleapis.com/revoke', ['token' => trim((string)file_get_contents(DIR . 'gbp-refresh-token.txt'))]);
    echo $status === 200 ? "The old token no longer works. Now run this without \"revoke\".\n" : 'Not revoked: ' . ($r['error_description'] ?? $r['error'] ?? "HTTP $status") . "\n";
} else {
    [$status, $r] = call('https://oauth2.googleapis.com/token', ['client_id' => $c['client_id'], 'client_secret' => $c['client_secret'], 'code' => rawurldecode($arg), 'grant_type' => 'authorization_code', 'redirect_uri' => BACK]);
    if (empty($r['refresh_token'])) die('Google gave no token: ' . ($r['error_description'] ?? $r['error'] ?? "HTTP $status") . "\n");
    [$status] = call('https://mybusinessbusinessinformation.googleapis.com/v1/locations/17781112455214903259?readMask=title', null, ['Authorization: Bearer ' . $r['access_token']]);
    if ($status !== 200) die("That account cannot open the South Tampa listing (HTTP $status). Nothing was saved.\n");
    file_put_contents(DIR . 'gbp-refresh-token.txt', $r['refresh_token']) or die("The token could not be saved.\n");
    echo "Saved, and it opens the listing.\n";
}
