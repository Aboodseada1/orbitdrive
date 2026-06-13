<?php
declare(strict_types=1);

session_set_cookie_params(['path' => '/rclone-oauth/', 'httponly' => true, 'secure' => true, 'samesite' => 'Lax']);
session_start();

$configPath = '/etc/rclone-oauth-bridge/config.php';
if (!is_readable($configPath)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Bridge config missing. Create /etc/rclone-oauth-bridge/config.php (see README there).\n";
    exit;
}
$config = require $configPath;
$key = $_GET['k'] ?? '';
if (!hash_equals((string)($config['bridge_secret'] ?? ''), $key)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Forbidden.\n";
    exit;
}

$redirectUri = rtrim((string)$config['redirect_uri'], '/');
$scope = 'https://www.googleapis.com/auth/drive';
$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;
$_SESSION['oauth_ok'] = 1;

$params = [
    'client_id' => $config['client_id'],
    'redirect_uri' => $redirectUri,
    'response_type' => 'code',
    'scope' => $scope,
    'access_type' => 'offline',
    'prompt' => 'consent',
    'state' => $state,
];
$url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
header('Location: ' . $url, true, 302);
exit;
