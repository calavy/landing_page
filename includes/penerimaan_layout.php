<?php
declare(strict_types=1);

function penerimaan_buka(string $judul, array $s, string $siteName, string $siteLogo): void
{
    $GLOBALS['psb_layout_settings'] = $s;
    $page = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'pendaftaran.php'));
    $isDaftar = $page === 'pendaftaran.php';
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
    <style>:root, body.psb-body { <?= psb_theme_style($s) ?> }</style>
</head>
<body class="psb-body<?= $isDaftar ? ' psb-page-daftar' : '' ?>">
<?php if ($isDaftar): ?>
<div class="psb-banner">
<?php endif; ?>
<header class="psb-top<?= $isDaftar ? ' psb-top-hero' : '' ?>">
    <div class="psb-wrap psb-top-inner">
        <a class="psb-brand" href="pendaftaran.php">
            <?php if (!$isDaftar): ?>
            <img src="<?= e($siteLogo) ?>" alt="Logo <?= e($siteName) ?>">
            <?php endif; ?>
            <span>
                <strong><?= e($siteName) ?></strong>
                <?php if (!$isDaftar): ?>
                <small><?= e(psb_val($s, 'psb_header_tag')) ?></small>
                <?php endif; ?>
            </span>
        </a>
        <nav class="psb-top-nav">
            <?php if (!$isDaftar): ?>
            <a href="pendaftaran.php">Halaman penerimaan</a>
            <a href="index.php">Beranda pondok</a>
            <a href="formulir.php"<?= $page === 'formulir.php' ? ' class="is-on"' : '' ?>>Masuk</a>
            <?php endif; ?>
            <a class="psb-nav-cta" href="formulir.php">Daftar Sekarang</a>
        </nav>
    </div>
</header>
<?php if ($isDaftar):
    $heroKicker = psb_val($s, 'psb_hero_kicker');
    $heroTitle = psb_val($s, 'psb_hero_title');
    $heroLead = psb_val($s, 'psb_hero_lead');
    $heroImage = asset_url($s['psb_hero_image'] ?? '');
    $heroPutri = asset_url('assets/santri-putri.png');
    $heroHeight = psb_hero_display_height($s);
    $heroX = psb_hero_axis($s, 'x');
    $heroY = psb_hero_axis($s, 'y');
    $heroVisualStyle = '--psb-hero-h: ' . $heroHeight . 'px'
        . '; --psb-hero-x: ' . $heroX . '%'
        . '; --psb-hero-y: ' . $heroY . '%';
    $heroRotate = $heroImage !== '' && $heroPutri !== '';
    ?>
<section class="psb-hero psb-hero-split">
    <div class="psb-wrap psb-hero-grid">
        <div class="psb-hero-copy">
            <p class="psb-kicker"><?= e($heroKicker) ?></p>
            <h1><?= e($heroTitle) ?></h1>
            <p><?= e($heroLead) ?></p>
            <div class="psb-hero-actions">
                <a class="psb-btn psb-btn-gold" href="formulir.php">Daftar Online</a>
                <a class="psb-btn psb-btn-outline" href="#alur">Lihat Alur</a>
            </div>
        </div>
        <div class="psb-hero-visual<?= $heroRotate ? ' is-rotate' : '' ?>" style="<?= e($heroVisualStyle) ?>"<?= $heroRotate ? ' data-hero-rotate' : '' ?>>
            <?php if ($heroRotate): ?>
            <img class="is-active" src="<?= e($heroImage) ?>" alt="Santri putra" data-hero-label="Santri Putra">
            <img src="<?= e($heroPutri) ?>" alt="Santri putri" data-hero-label="Santri Putri">
            <span class="psb-hero-label" data-hero-caption>Santri Putra</span>
            <?php elseif ($heroImage !== ''): ?>
            <img class="is-active" src="<?= e($heroImage) ?>" alt="Santri putra">
            <span class="psb-hero-label">Santri Putra</span>
            <?php elseif ($heroPutri !== ''): ?>
            <img class="is-active" src="<?= e($heroPutri) ?>" alt="Santri putri">
            <span class="psb-hero-label">Santri Putri</span>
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
    <?php
}

function penerimaan_tutup(): void
{
    $s = is_array($GLOBALS['psb_layout_settings'] ?? null) ? $GLOBALS['psb_layout_settings'] : [];
    ?>
</main>
<footer class="psb-foot">
    <div class="psb-wrap"><?= e(psb_val($s, 'psb_footer_text')) ?></div>
</footer>
</body>
</html>
    <?php
}
