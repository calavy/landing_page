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
    <link href="assets/css/penerimaan.css" rel="stylesheet">
</head>
<body class="psb-body<?= $isDaftar ? ' psb-page-daftar' : '' ?>">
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
        <div class="psb-hero-visual">
            <div class="psb-hero-placeholder">
                <span>Foto santri</span>
            </div>
        </div>
    </div>
</section>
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
