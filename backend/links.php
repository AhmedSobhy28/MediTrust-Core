<?php
/**
 * links.php - the absolute URL a printed QR should open, and the code inside
 * whatever a scanner read.
 *
 * New labels carry the public leaflet URL, so a normal phone camera opens the
 * leaflet straight away. Older labels carry the bare hash. Everything that
 * reads a code accepts both forms, so old and new packaging both work.
 */

require_once __DIR__ . '/scheme.php';

if (!function_exists('meditrust_leaflet_url')) {
    /** The public leaflet page for one code, as printed inside the QR. */
    function meditrust_leaflet_url($hash)
    {
        return meditrust_base_url() . '/leaflet.php?hash=' . rawurlencode((string) $hash);
    }
}

if (!function_exists('meditrust_hash_from_payload')) {
    /**
     * The code inside a scanned payload: a bare hash, or the leaflet URL on
     * newer labels. Returns '' when the payload holds no usable code.
     */
    function meditrust_hash_from_payload($payload)
    {
        $payload = trim((string) $payload);
        if ($payload === '') {
            return '';
        }
        $looks_like_url = (stripos($payload, 'leaflet.php') !== false) || (strpos($payload, '://') !== false);
        if (!$looks_like_url) {
            return $payload;
        }
        $query = parse_url($payload, PHP_URL_QUERY);
        if (is_string($query) && $query !== '') {
            parse_str($query, $params);
            if (!empty($params['hash']) && is_string($params['hash'])) {
                return trim($params['hash']);
            }
        }
        if (preg_match('/[?&]hash=([^&#\s]+)/', $payload, $m)) {
            return trim(rawurldecode($m[1]));
        }
        return '';
    }
}
