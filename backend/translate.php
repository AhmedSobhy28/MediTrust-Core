<?php
/**
 * MediTrust - machine translation of the leaflet into Arabic.
 * Runs at save time only (add_med.php). Pages never call a translation API.
 * Tries Lingva first (no API key), then MyMemory.
 *
 * Names: brand and product names are swapped for placeholders before the text
 * leaves the server, then put back, so they stay in Latin script. Numbers are
 * not swapped (an engine once rewrote a number placeholder into a different
 * number); they are checked afterwards instead, and Arabic-Indic digits are
 * normalised back to Western ones.
 */

/**
 * One-line switch: true also keeps the generic name in Latin script.
 * false (default) protects the brand/product name only and lets the generic
 * name be translated.
 */
if (!defined('MEDITRUST_PROTECT_GENERIC')) {
    define('MEDITRUST_PROTECT_GENERIC', false);
}

if (!function_exists('meditrust_split_chunks')) {
    function meditrust_split_chunks($text, $max = 450)
    {
        $text = trim(preg_replace('/\s+/u', ' ', (string) $text));
        if ($text === '') { return []; }
        $sentences = preg_split('/(?<=[.!?])\s+/u', $text);
        $chunks = [];
        $buf = '';
        foreach ($sentences as $s) {
            if ($buf === '') { $buf = $s; continue; }
            if (mb_strlen($buf . ' ' . $s, 'UTF-8') <= $max) { $buf .= ' ' . $s; }
            else { $chunks[] = $buf; $buf = $s; }
        }
        if ($buf !== '') { $chunks[] = $buf; }
        $out = [];
        foreach ($chunks as $c) {
            while (mb_strlen($c, 'UTF-8') > $max) {
                $out[] = mb_substr($c, 0, $max, 'UTF-8');
                $c = mb_substr($c, $max, null, 'UTF-8');
            }
            if (trim($c) !== '') { $out[] = $c; }
        }
        return $out;
    }
}

if (!function_exists('meditrust_http_get')) {
    function meditrust_http_get($url, $timeout = 8)
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_USERAGENT => 'MediTrust/1.0 (student project)',
            ]);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            if ($body === false || $code >= 400) { return [false, $err !== '' ? $err : ('HTTP ' . $code)]; }
            return [true, $body];
        }
        $ctx = stream_context_create(['http' => ['timeout' => $timeout, 'user_agent' => 'MediTrust/1.0']]);
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) { return [false, 'request failed']; }
        return [true, $body];
    }
}

if (!function_exists('meditrust_name_terms')) {
    /**
     * The names that must survive translation in Latin script.
     * The whole product name, each of its words, and (only when the switch is
     * on) the generic name and its words.
     */
    function meditrust_name_terms($product_name, $generic_name = '')
    {
        $terms = [];
        $add = function ($s) use (&$terms) {
            $s = trim(preg_replace('/\s+/u', ' ', (string) $s));
            if ($s === '' || mb_strlen($s, 'UTF-8') < 3) { return; }
            if (!preg_match('/[A-Za-z]/', $s)) { return; }
            if (!preg_match('/\d/', $s)) { $terms[] = $s; }
            foreach (preg_split('/[^A-Za-z]+/u', $s) as $w) {
                if (mb_strlen($w, 'UTF-8') >= 3) { $terms[] = $w; }
            }
        };
        $add($product_name);
        if (MEDITRUST_PROTECT_GENERIC) { $add($generic_name); }
        return array_values(array_unique($terms));
    }
}

if (!function_exists('meditrust_protect_names')) {
    function meditrust_protect_names($text, array $terms)
    {
        $map = [];
        $n = 0;
        $terms = array_values(array_unique(array_filter(array_map('trim', $terms), function ($t) {
            return $t !== '' && mb_strlen($t, 'UTF-8') > 1 && preg_match('/[A-Za-z]/', $t);
        })));
        // longest first so "Panadol Extra" wins over "Panadol"
        usort($terms, function ($a, $b) { return mb_strlen($b, 'UTF-8') - mb_strlen($a, 'UTF-8'); });
        foreach ($terms as $term) {
            $n++;
            $ph = 'ZQ' . $n . 'KZ';
            $count = 0;
            $text = preg_replace('/' . preg_quote($term, '/') . '/iu', $ph, $text, -1, $count);
            if ($count > 0) { $map[$ph] = ['term' => $term, 'count' => $count]; }
        }
        return [$text, $map];
    }
}

if (!function_exists('meditrust_restore_names')) {
    function meditrust_restore_names($text, array $map)
    {
        $problems = [];
        foreach ($map as $ph => $info) {
            $found = substr_count($text, $ph);
            if ($found !== $info['count']) {
                $problems[] = $info['term'] . ' (expected ' . $info['count'] . ', engine returned ' . $found . ')';
            }
            $text = str_replace($ph, $info['term'], $text);
        }
        if (preg_match_all('/ZQ\d+KZ/u', $text, $mm)) {
            $problems[] = 'placeholder left in output: ' . implode(',', $mm[0]);
        }
        return [$text, $problems];
    }
}

if (!function_exists('meditrust_western_digits')) {
    function meditrust_western_digits($text)
    {
        return strtr($text, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }
}

if (!function_exists('meditrust_numbers_in')) {
    function meditrust_numbers_in($text)
    {
        preg_match_all('/\d+(?:[.,]\d+)?/', (string) $text, $m);
        return $m[0];
    }
}

if (!function_exists('meditrust_engine_lingva')) {
    function meditrust_engine_lingva(array $paragraphs)
    {
        $parts = [];
        foreach ($paragraphs as $c) {
            list($ok, $body) = meditrust_http_get('https://lingva.ml/api/v1/ar/en/' . rawurlencode($c), 8);
            if (!$ok) { return [false, '', 'lingva: ' . $body]; }
            $json = json_decode($body, true);
            if (!is_array($json) || empty($json['translation'])) { return [false, '', 'lingva: bad payload ' . substr((string) $body, 0, 120)]; }
            $parts[] = trim((string) $json['translation']);
        }
        return [true, implode("\n\n", $parts), ''];
    }
}

if (!function_exists('meditrust_engine_mymemory')) {
    function meditrust_engine_mymemory(array $paragraphs)
    {
        $parts = [];
        foreach ($paragraphs as $c) {
            list($ok, $body) = meditrust_http_get('https://api.mymemory.translated.net/get?q=' . rawurlencode($c) . '&langpair=en%7Car', 8);
            if (!$ok) { return [false, '', 'mymemory: ' . $body]; }
            $json = json_decode($body, true);
            if (!is_array($json) || empty($json['responseData']['translatedText'])) { return [false, '', 'mymemory: bad payload']; }
            $piece = trim((string) $json['responseData']['translatedText']);
            if (stripos($piece, 'MYMEMORY WARNING') !== false) { return [false, '', 'mymemory: quota warning']; }
            $parts[] = $piece;
        }
        return [true, implode("\n\n", $parts), ''];
    }
}

if (!function_exists('meditrust_translate_ar')) {
    /**
     * @param string $text     English leaflet
     * @param array  $terms    names that must stay in Latin script (see meditrust_name_terms)
     * @return array{ok:bool,text:string,engine:string,error:string,names:array,name_problems:array,missing_numbers:array}
     */
    function meditrust_translate_ar($text, array $terms = [])
    {
        $result = [
            'ok' => false, 'text' => '', 'engine' => '', 'error' => '', 'lingva_error' => '',
            'names' => [], 'name_problems' => [], 'missing_numbers' => [],
        ];
        $chunks = meditrust_split_chunks($text, 450);
        if (!$chunks) { $result['error'] = 'nothing to translate'; return $result; }

        list($protected, $map) = meditrust_protect_names($text, $terms);
        $result['names'] = array_values(array_map(function ($i) { return $i['term']; }, $map));

        $paragraphs = [];
        foreach (preg_split('/\n\s*\n/', trim((string) $protected)) as $para) {
            $para = trim(preg_replace('/[ \t]+/', ' ', $para));
            if ($para !== '') { $paragraphs[] = $para; }
        }
        if (!$paragraphs) { $paragraphs = meditrust_split_chunks($protected, 450); }

        $src_numbers = meditrust_numbers_in($text);

        foreach (['lingva', 'mymemory'] as $engine) {
            $fn = $engine === 'lingva' ? 'meditrust_engine_lingva' : 'meditrust_engine_mymemory';
            list($ok, $joined, $err) = $fn($paragraphs);
            if (!$ok) {
                $result[$engine . '_error'] = $err;
                $result['error'] = $err;
                continue;
            }
            if (!preg_match('/\p{Arabic}/u', $joined)) {
                $result[$engine . '_error'] = $engine . ': no arabic in output';
                $result['error'] = $result[$engine . '_error'];
                continue;
            }
            list($restored, $problems) = meditrust_restore_names($joined, $map);
            $restored = meditrust_western_digits($restored);
            if (!empty($problems)) {
                $result[$engine . '_error'] = $engine . ': name check failed - ' . implode('; ', $problems);
                $result['error'] = $result[$engine . '_error'];
                $result['name_problems'] = $problems;
                continue;
            }
            $dst_numbers = meditrust_numbers_in($restored);
            return [
                'ok' => true,
                'text' => $restored,
                'engine' => $engine,
                'error' => '',
                'lingva_error' => $result['lingva_error'],
                'names' => $result['names'],
                'name_problems' => [],
                'missing_numbers' => array_values(array_diff($src_numbers, $dst_numbers)),
            ];
        }
        return $result;
    }
}
