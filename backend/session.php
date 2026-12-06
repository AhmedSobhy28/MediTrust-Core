<?php
// One place that starts the session with safer cookie flags, so every page
// gets an HttpOnly, SameSite cookie and the Secure flag when the request is https.
require_once __DIR__ . '/scheme.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => meditrust_is_https(),
    ]);
    session_start();
}
