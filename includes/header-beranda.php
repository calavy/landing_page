<?php
declare(strict_types=1);

if (!isset($s, $siteName, $siteLogo)) {
    http_response_code(404);
    exit;
}

$pageTitle = $pageTitle ?? ($judul ?? ($siteName . ' | Pondok Pesantren Salafiyah'));
$pageDescription = $pageDescription ?? ($siteName . ' — ' . (string) ($s['hero_tagline'] ?? ''));
$landingHome = true;
$nav = is_array($nav ?? null) ? $nav : [];

require __DIR__ . '/landing_head.php';
require __DIR__ . '/landing_nav.php';
