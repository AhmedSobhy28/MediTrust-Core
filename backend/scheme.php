<?php
// Whether this request came in over https, and the public address the app
// prints into QR codes. Both live here so the cookie flag and the printed
// links can never disagree about the scheme.

if (!function_exists('meditrust_is_https')) {
    function meditrust_is_https()
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO'])
            && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
            return true;
        }
        return isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443;
    }
}

if (!function_exists('meditrust_base_url')) {
    // Fixed on purpose: a label is printed once and scanned months later, so
    // the URL inside it must not depend on how the admin happened to browse.
    function meditrust_base_url()
    {
        return 'https://meditrust.great-site.net';
    }
}
