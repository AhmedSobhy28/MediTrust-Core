<?php
// A small CSRF helper for the forms that change data.
// The token lives in the session and is compared with hash_equals, so a page
// hosted somewhere else cannot make a logged-in visitor's browser post for them.
require_once __DIR__ . '/session.php';

function meditrust_csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function meditrust_csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(meditrust_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function meditrust_csrf_ok()
{
    $sent = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
    return $sent !== ''
        && !empty($_SESSION['csrf_token'])
        && hash_equals((string) $_SESSION['csrf_token'], $sent);
}
