<?php

/**
 * URL publik aplikasi buku tamu (folder public/).
 */
function buku_tamu_url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $docRoot = rtrim(str_replace('\\', '/', (string) ($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
        $publicRoot = str_replace('\\', '/', (string) (realpath(__DIR__ . '/../public') ?: (__DIR__ . '/../public')));
        if ($docRoot !== '' && str_starts_with($publicRoot, $docRoot)) {
            $base = rtrim(substr($publicRoot, strlen($docRoot)), '/');
        } else {
            $config = require __DIR__ . '/app.php';
            $base = rtrim(rawurldecode($config['base_url'] ?? ''), '/');
        }
    }

    $path = ltrim(str_replace('\\', '/', $path), '/');
    $url = $path === '' ? $base . '/' : $base . '/' . $path;

    return str_replace(' ', '%20', $url);
}
