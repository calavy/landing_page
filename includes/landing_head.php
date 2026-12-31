<?php
declare(strict_types=1);
/** @var array<string, mixed> $s */
/** @var string $siteName */
/** @var string $siteLogo */
/** @var string $pageTitle */
/** @var string $pageDescription */
$logoSize = max(32, min(120, (int) ($s['navbar_logo_size'] ?? 58)));
$brandFont = max(0.9, min(2.5, (float) ($s['navbar_brand_font_size'] ?? 1.35)));
$heroFont = max(1.5, min(4, (float) ($s['hero_tagline_font_size'] ?? 2.75)));
$sectionFont = max(1.25, min(3, (float) ($s['section_title_font_size'] ?? 2)));
$navFont = max(0.75, min(1.25, (float) ($s['nav_link_font_size'] ?? 0.95)));
$galleryThumbH = max(80, min(250, (int) ($s['gallery_thumb_height'] ?? 130)));
$galleryFasH = max(120, min(350, (int) ($s['gallery_fasilitas_height'] ?? 200)));
$blogImgH = max(120, min(400, (int) ($s['blog_image_height'] ?? 200)));
$muassisMaxW = max(60, min(100, (int) ($s['muassis_photo_max_width'] ?? 100)));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" href="<?= e($siteLogo) ?>" type="image/png">
    <link rel="apple-touch-icon" href="<?= e($siteLogo) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css?v=<?= (int) @filemtime(BASE_PATH . '/assets/css/style.css') ?>" rel="stylesheet">
    <style>
        :root {
            --navbar-logo-size: <?= $logoSize ?>px;
            --navbar-brand-font: <?= $brandFont ?>rem;
            --hero-tagline-font: <?= $heroFont ?>rem;
            --section-title-font: <?= $sectionFont ?>rem;
            --nav-link-font: <?= $navFont ?>rem;
            --gallery-thumb-height: <?= $galleryThumbH ?>px;
            --gallery-fasilitas-height: <?= $galleryFasH ?>px;
            --blog-image-height: <?= $blogImgH ?>px;
            --muassis-photo-max-width: <?= $muassisMaxW ?>%;
        }
    </style>
</head>
<body>
