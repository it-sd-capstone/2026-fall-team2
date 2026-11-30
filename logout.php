<?php
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Use the Log out button to end your session.');
}

checkCsrf();

$_SESSION = [];
$options = session_get_cookie_params();

setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $options['path'],
    'domain' => $options['domain'],
    'secure' => $options['secure'],
    'httponly' => $options['httponly'],
    'samesite' => $options['samesite'],
]);

session_destroy();

header('Location: index.php');
exit;