<?php
declare(strict_types=1);

if (!isset($s, $siteName, $siteLogo, $judul)) {
    http_response_code(404);
    exit;
}

$s = psb_apply_whatsapp_settings($s);
$GLOBALS['psb_layout_settings'] = $s;
$page = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'pendaftaran.php'));
$isDaftar = $page === 'pendaftaran.php';
$isFormulir = $page === 'formulir.php';
$isBiaya = $page === 'biaya.php';
$nav = is_array($nav ?? null) ? $nav : [];
$footerLinks = is_array($footerLinks ?? null) ? $footerLinks : [];
$appButtons = is_array($appButtons ?? null) ? $appButtons : [];
$GLOBALS['psb_layout_nav'] = $nav;
$GLOBALS['psb_layout_footer_links'] = $footerLinks;
$GLOBALS['psb_layout_app_buttons'] = $appButtons;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul) ?> | <?= e($siteName) ?></title>
    <link rel="icon" href="<?= e($siteLogo) ?>" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/penerimaan.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/penerimaan.css') ?>" rel="stylesheet">
    <style>:root { <?= psb_theme_style($s) ?><?= $isDaftar ? ';' . psb_hero_root_style($s) : '' ?> }</style>
</head>
<body class="psb-body<?= $isDaftar ? ' psb-page-daftar' : '' ?><?= $isFormulir ? ' psb-page-formulir' : '' ?><?= $isBiaya ? ' psb-page-biaya' : '' ?>">
<header class="psb-top" data-site-header>
    <div class="psb-wrap psb-top-inner">
        <a class="psb-brand" href="index.php">
            <img src="<?= e($siteLogo) ?>" alt="Logo <?= e($siteName) ?>">
            <span>
                <strong><?= e($siteName) ?></strong>
                <small><?= e(psb_val($s, 'psb_header_tag')) ?></small>
            </span>
        </a>
        <nav class="psb-top-nav">
            <a href="index.php">Beranda</a>
            <a href="pendaftaran.php"<?= $isDaftar ? ' class="is-on"' : '' ?>>Penerimaan</a>
            <a href="biaya.php"<?= $isBiaya ? ' class="is-on"' : '' ?>>Informasi biaya</a>
            <a href="formulir.php"<?= $isFormulir ? ' class="is-on"' : '' ?>>Formulir</a>
            <a class="psb-nav-cta" href="formulir.php">Daftar Sekarang</a>
        </nav>
    </div>
</header>
<?php if ($isDaftar):
    $heroKicker = psb_val($s, 'psb_hero_kicker');
    $heroTitle = psb_val($s, 'psb_hero_title');
    $heroLead = psb_val($s, 'psb_hero_lead');
    $heroImage = asset_url($s['psb_hero_image'] ?? '');
    $heroPutri = psb_hero_putri_image($s);
    $heroHeight = psb_hero_display_height($s);
    $heroX = psb_hero_axis($s, 'x');
    $heroY = psb_hero_axis($s, 'y');
    $heroVisualStyle = '--psb-hero-h: ' . $heroHeight . 'px'
        . '; --psb-hero-x: ' . $heroX . '%'
        . '; --psb-hero-y: ' . $heroY . '%';
    $heroRotate = $heroImage !== '' && $heroPutri !== '';
    $heroBgSlides = [];
    foreach (psb_hero_public_slides($s) as $slide) {
        $src = psb_hero_slide_url((string) $slide['path']);
        if ($src === '') {
            continue;
        }
        $heroBgSlides[] = $src;
    }
    $heroIntervalMs = psb_hero_interval($s) * 1000;
    ?>
<div class="psb-banner" style="<?= e(psb_hero_banner_style($s)) ?>">
<?php if ($heroBgSlides !== []): ?>
<div class="psb-hero-bg" data-hero-bg data-hero-interval="<?= (int) $heroIntervalMs ?>">
    <?php foreach ($heroBgSlides as $i => $src): ?>
    <img class="<?= $i === 0 ? 'is-active' : '' ?>" src="<?= e($src) ?>" alt="Foto pondok">
    <?php endforeach; ?>
</div>
<div class="psb-hero-shade" aria-hidden="true"></div>
<?php endif; ?>
<section class="psb-hero psb-hero-split">
    <div class="psb-hero-wrap psb-hero-grid">
        <div class="psb-hero-copy">
            <p class="psb-kicker"><?= e($heroKicker) ?></p>
            <h1><?= e($heroTitle) ?></h1>
            <p><?= e($heroLead) ?></p>
            <div class="psb-hero-actions">
                <a class="psb-btn psb-btn-gold" href="formulir.php">Daftar Online</a>
                <a class="psb-btn psb-btn-outline" href="#alur">Lihat Alur</a>
                <a class="psb-btn psb-btn-outline" href="biaya.php"><?= e(psb_val($s, 'psb_cta_biaya_btn')) ?></a>
            </div>
        </div>
        <div class="psb-hero-visual<?= $heroRotate ? ' is-rotate' : '' ?>" style="<?= e($heroVisualStyle) ?>"<?= $heroRotate ? ' data-hero-rotate' : '' ?>>
            <?php if ($heroRotate): ?>
            <img class="is-active" src="<?= e($heroImage) ?>" alt="Santri putra">
            <img src="<?= e($heroPutri) ?>" alt="Santri putri">
            <?php elseif ($heroImage !== ''): ?>
            <img class="is-active" src="<?= e($heroImage) ?>" alt="Santri putra">
            <?php elseif ($heroPutri !== ''): ?>
            <img class="is-active" src="<?= e($heroPutri) ?>" alt="Santri putri">
            <?php else: ?>
            <div class="psb-hero-placeholder">
                <span>Foto santri</span>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>
</div>
<?php endif; ?>
<main class="psb-wrap psb-main<?= $isDaftar ? ' has-hero' : '' ?>">
