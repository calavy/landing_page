<?php
declare(strict_types=1);

function penerimaan_buka(string $judul, array $s, string $siteName, string $siteLogo): void
{
    $GLOBALS['psb_layout_settings'] = $s;
    $page = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'pendaftaran.php'));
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
<body class="psb-body">
<header class="psb-top">
    <div class="psb-wrap psb-top-inner">
        <a class="psb-brand" href="pendaftaran.php">
            <img src="<?= e($siteLogo) ?>" alt="Logo <?= e($siteName) ?>">
            <span>
                <strong><?= e($siteName) ?></strong>
                <small><?= e(psb_val($s, 'psb_header_tag')) ?></small>
            </span>
        </a>
        <nav class="psb-top-nav">
            <a href="pendaftaran.php"<?= $page === 'pendaftaran.php' ? ' class="is-on"' : '' ?>>Halaman penerimaan</a>
            <a href="index.php">Beranda pondok</a>
            <a href="formulir.php"<?= $page === 'formulir.php' ? ' class="is-on"' : '' ?>>Masuk</a>
        </nav>
    </div>
</header>
<?php if ($page === 'pendaftaran.php'):
    $heroImg = trim((string) ($s['psb_hero_image'] ?? ''));
    $heroSrc = $heroImg !== '' ? asset_url($heroImg) : '';
    $heroH = max(160, min(520, (int) ($s['psb_hero_height'] ?? 280)));
    $heroOv = max(0, min(80, (int) ($s['psb_hero_overlay'] ?? 50))) / 100;
    $heroPosRaw = (string) ($s['psb_hero_position'] ?? 'center');
    $heroPos = in_array($heroPosRaw, ['top', 'center', 'bottom'], true) ? $heroPosRaw : 'center';
    $heroKicker = psb_val($s, 'psb_hero_kicker');
    $heroTitle = psb_val($s, 'psb_hero_title');
    $heroLead = psb_val($s, 'psb_hero_lead');
    $heroStyle = '--psb-hero-h:' . $heroH . 'px;--psb-hero-overlay:' . $heroOv . ';--psb-hero-pos:' . $heroPos . ';';
    if ($heroSrc !== '') {
        $heroStyle .= 'background-image:url(' . e($heroSrc) . ');';
    }
    ?>
<section class="psb-hero<?= $heroSrc !== '' ? ' has-img' : '' ?>" style="<?= $heroStyle ?>">
    <div class="psb-wrap psb-hero-inner">
        <p class="psb-kicker"><?= e($heroKicker) ?></p>
        <h1><?= e($heroTitle) ?></h1>
        <p><?= e($heroLead) ?></p>
    </div>
</section>
<?php endif; ?>
<main class="psb-wrap psb-main<?= $page === 'pendaftaran.php' ? ' has-hero' : '' ?>">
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
