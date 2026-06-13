<?php
declare(strict_types=1);

session_set_cookie_params(['path' => '/rclone-oauth/', 'httponly' => true, 'secure' => true, 'samesite' => 'Lax']);
session_start();

header('Content-Type: text/html; charset=utf-8');
$configPath = '/etc/rclone-oauth-bridge/config.php';
if (!is_readable($configPath)) {
    http_response_code(500);
    echo '<p>Bridge config missing.</p>';
    exit;
}
$config = require $configPath;
$redirectUri = rtrim((string)$config['redirect_uri'], '/');

if (isset($_GET['error'])) {
    http_response_code(400);
    $desc = htmlspecialchars((string)($_GET['error_description'] ?? $_GET['error']), ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>OAuth error</title></head><body style="font-family:sans-serif;padding:2rem;">';
    echo '<h1>Google returned an error</h1><p>' . $desc . '</p>';
    echo '<p>If you see <b>redirect_uri_mismatch</b>, add this exact URL as an authorized redirect in Google Cloud (Web client):<br><code>' . htmlspecialchars($redirectUri, ENT_QUOTES, 'UTF-8') . '</code></p>';
    echo '</body></html>';
    exit;
}

$code = $_GET['code'] ?? '';
$state = $_GET['state'] ?? '';
if ($code === '' || $state === '' || empty($_SESSION['oauth_state']) || !hash_equals($_SESSION['oauth_state'], $state)) {
    http_response_code(400);
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Invalid callback</title></head><body style="font-family:sans-serif;padding:2rem;"><h1>Invalid or expired session</h1><p>Open the start link again.</p></body></html>';
    exit;
}

unset($_SESSION['oauth_state'], $_SESSION['oauth_ok']);

$post = [
    'code' => $code,
    'client_id' => $config['client_id'],
    'client_secret' => $config['client_secret'],
    'redirect_uri' => $redirectUri,
    'grant_type' => 'authorization_code',
];

$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($post),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30,
]);
$raw = curl_exec($ch);
$err = curl_error($ch);
$codeHttp = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($raw === false || $codeHttp !== 200) {
    http_response_code(502);
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Token exchange failed</title></head><body style="font-family:sans-serif;padding:2rem;">';
    echo '<h1>Token exchange failed</h1><pre style="white-space:pre-wrap;">' . htmlspecialchars($raw ?: $err, ENT_QUOTES, 'UTF-8') . '</pre>';
    echo '</body></html>';
    exit;
}

$data = json_decode($raw, true);
if (!is_array($data) || empty($data['access_token'])) {
    http_response_code(502);
    echo '<!DOCTYPE html><html><body><h1>Bad token response</h1><pre>' . htmlspecialchars($raw, ENT_QUOTES, 'UTF-8') . '</pre></body></html>';
    exit;
}

$expiresIn = (int)($data['expires_in'] ?? 3600);
$dt = new DateTimeImmutable('@' . (time() + $expiresIn), new DateTimeZone('UTC'));
$expiry = $dt->format('Y-m-d\TH:i:s.u') . 'Z';

$tokenObj = [
    'access_token' => $data['access_token'],
    'token_type' => $data['token_type'] ?? 'Bearer',
    'refresh_token' => $data['refresh_token'] ?? '',
    'expiry' => $expiry,
    'expires_in' => $expiresIn,
];
$tokenLine = 'token = ' . json_encode($tokenObj, JSON_UNESCAPED_SLASHES);
$noRefresh = ($tokenObj['refresh_token'] ?? '') === '';

$spool = '/var/lib/rclone-oauth';
$applyOk = false;
$applyMsg = '';
if (!is_dir($spool) || !is_writable($spool)) {
    $applyMsg = 'Spool directory missing or not writable (/var/lib/rclone-oauth).';
} else {
    $tmp = $spool . '/incoming.' . bin2hex(random_bytes(8)) . '.json';
    if (file_put_contents($tmp, json_encode($tokenObj, JSON_UNESCAPED_SLASHES)) === false) {
        $applyMsg = 'Could not write token file.';
    } else {
        chmod($tmp, 0640);
        $cmd = '/usr/bin/sudo /usr/local/bin/rclone-apply-oauth-token ' . escapeshellarg($tmp) . ' 2>&1';
        exec($cmd, $out, $ret);
        $applyOk = ($ret === 0);
        $applyMsg = $applyOk ? 'ok' : implode("\n", $out);
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>rclone token ready</title>
<style>
body{font-family:system-ui,sans-serif;background:#0f1115;color:#e8eaef;padding:1.5rem;line-height:1.5;max-width:52rem;margin:0 auto}
h1{font-size:1.25rem;margin-bottom:.5rem}
.ok{color:#4ade80}
.err{color:#f87171}
pre{background:#1a1d24;border:1px solid #2d3340;border-radius:8px;padding:1rem;overflow:auto;font-size:12px;word-break:break-all}
p.muted{color:#94a3b8;font-size:.9rem}
</style>
</head>
<body>
<?php if ($applyOk): ?>
<h1 class="ok">Signed in — saved on server</h1>
<p>Your token was written to <code>/root/.config/rclone/rclone.conf</code> automatically. If the nightly backup is waiting, it will detect this and continue (smoke test + full backup).</p>
<?php else: ?>
<h1 class="err">Signed in, but server save failed</h1>
<p>Copy the line below into <code>rclone.conf</code> manually, or ask admin to fix sudo / spool:</p>
<pre><?= htmlspecialchars($applyMsg, ENT_QUOTES, 'UTF-8') ?></pre>
<?php endif; ?>
<?php if ($noRefresh): ?>
<p style="color:#fbbf24"><strong>No refresh token.</strong> In <a href="https://myaccount.google.com/permissions" style="color:#93c5fd">Google Account → Third-party access</a>, remove this app, then open the start link again.</p>
<?php endif; ?>
<?php if (!$applyOk): ?>
<pre id="t"><?= htmlspecialchars($tokenLine, ENT_QUOTES, 'UTF-8') ?></pre>
<?php endif; ?>
<p class="muted">You can close this tab.</p>
</body>
</html>
