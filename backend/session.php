<?php
// One place that starts the session with safer cookie flags.
// Include it instead of calling session_start() directly, so every page gets
// an HttpOnly, SameSite cookie and the Secure flag whenever the request is https.
if (session_status() === PHP_SESSION_NONE) {
    $is_https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $is_https,
    ]);
    session_start();
}
