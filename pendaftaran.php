<?php
declare(strict_types=1);

define('BASE_PATH', __DIR__);

if (!file_exists(BASE_PATH . '/config/database.php')) {
    die('Konfigurasi belum ada. Jalankan <a href="install.php">install.php</a> terlebih dahulu.');
}

require_once BASE_PATH . '/includes/bootstrap.php';
require_once BASE_PATH . '/includes/penerimaan_layout.php';

try {
    $s = content()->getSettings();
    $galleryPenerimaan = content()->getGalleryPenerimaan();
} catch (Throwable $e) {
    die('Database belum terpasang. <a href="install.php">Klik di sini untuk instalasi</a>.');
}

$siteName = $s['site_name'] ?? 'A.P.I Nailul Muna';
$siteLogo = asset_url($s['site_logo'] ?? '', 'assets/images/logo-nme.png');
$visiText = trim((string) ($s['visi_text'] ?? ''));
if ($visiText === '') {
    $visiText = trim((string) ($s['muassis_vision'] ?? ''));
}
$misiText = trim((string) ($s['misi_text'] ?? ''));
if ($misiText === '') {
    $misiText = 'Mendidik santri yang tafaqquh fiddin, berakhlakul karimah, mandiri, dan melek teknologi melalui kurikulum diniyah, tahfidz, dan pembiasaan adab pesantren.';
}

penerimaan_buka('Penerimaan Santri Baru', $s, $siteName, $siteLogo);
?>
<ul class="psb-page-nav">
    <li><a href="formulir.php"><?= e(psb_val($s, 'psb_cta_form_btn')) ?></a></li>
    <li><a href="biaya.php"><?= e(psb_val($s, 'psb_cta_biaya_title')) ?></a></li>
    <li><a href="#program"><?= e(psb_val($s, 'psb_program_title')) ?></a></li>
    <li><a href="#fasilitas"><?= e(psb_val($s, 'psb_sarana_kicker')) ?></a></li>
    <li><a href="#galeri"><?= e(psb_val($s, 'psb_galeri_title')) ?></a></li>
    <li><a href="#visi-misi"><?= e(psb_val($s, 'psb_visi_title')) ?></a></li>
    <li><a href="#kontak"><?= e(psb_val($s, 'psb_kontak_title')) ?></a></li>
</ul>

<div class="psb-grid-2">
    <div class="psb-card">
        <h2><?= e(psb_val($s, 'psb_cta_form_title')) ?></h2>
        <p><?= e(psb_val($s, 'psb_cta_form_text')) ?></p>
        <div class="psb-actions" style="margin-top:0.4rem">
            <a class="psb-btn psb-btn-gold" href="formulir.php"><?= e(psb_val($s, 'psb_cta_form_btn')) ?></a>
        </div>
    </div>
    <div class="psb-card">
        <h2><?= e(psb_val($s, 'psb_cta_biaya_title')) ?></h2>
        <p><?= e(psb_val($s, 'psb_cta_biaya_text')) ?></p>
        <div class="psb-actions" style="margin-top:0.4rem">
            <a class="psb-btn psb-btn-line" href="biaya.php"><?= e(psb_val($s, 'psb_cta_biaya_btn')) ?></a>
        </div>
    </div>
</div>

<p class="psb-kicker" id="program" style="margin-top:1.6rem"><?= e(psb_val($s, 'psb_program_kicker')) ?></p>
<h1><?= e(psb_val($s, 'psb_program_title')) ?></h1>
<div class="psb-grid-2">
    <div class="psb-card">
        <h2><?= e(psb_val($s, 'psb_kajian_title')) ?></h2>
        <ol class="psb-syarat">
            <?php foreach (psb_lines($s, 'psb_kajian_items') as $item): ?>
            <li><?= e($item) ?></li>
            <?php endforeach; ?>
        </ol>
    </div>
    <div class="psb-card">
        <h2><?= e(psb_val($s, 'psb_ekstra_title')) ?></h2>
        <ol class="psb-syarat">
            <?php foreach (psb_lines($s, 'psb_ekstra_items') as $item): ?>
            <li><?= e($item) ?></li>
            <?php endforeach; ?>
        </ol>
    </div>
</div>

<p class="psb-kicker" id="fasilitas" style="margin-top:1.6rem"><?= e(psb_val($s, 'psb_sarana_kicker')) ?></p>
<h1><?= e(psb_val($s, 'psb_sarana_title')) ?></h1>
<div class="psb-card">
    <ol class="psb-syarat">
        <?php foreach (psb_lines($s, 'psb_sarana_items') as $item): ?>
        <li><?= e($item) ?></li>
        <?php endforeach; ?>
    </ol>
</div>

<p class="psb-kicker" id="galeri" style="margin-top:1.6rem"><?= e(psb_val($s, 'psb_galeri_kicker')) ?></p>
<h1><?= e(psb_val($s, 'psb_galeri_title')) ?></h1>
<p><?= e(psb_val($s, 'psb_galeri_lead')) ?></p>
<?php if (!empty($galleryPenerimaan)): ?>
<div class="psb-galeri">
    <?php foreach ($galleryPenerimaan as $g): ?>
    <figure>
        <img src="<?= e(asset_url($g['image_path'])) ?>" alt="<?= e($g['title']) ?>" loading="lazy">
        <figcaption><?= e($g['title']) ?></figcaption>
    </figure>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="psb-card">
    <p><?= e(psb_val($s, 'psb_galeri_empty')) ?></p>
</div>
<?php endif; ?>

<p class="psb-kicker" id="visi-misi" style="margin-top:1.6rem"><?= e(psb_val($s, 'psb_visi_kicker')) ?></p>
<h1><?= e(psb_val($s, 'psb_visi_title')) ?></h1>
<div class="psb-grid-2">
    <div class="psb-card">
        <h2>Visi</h2>
        <p><?= nl2br(e($visiText)) ?></p>
    </div>
    <div class="psb-card">
        <h2>Misi</h2>
        <p><?= nl2br(e($misiText)) ?></p>
    </div>
</div>

<p class="psb-kicker" id="kontak" style="margin-top:1.6rem"><?= e(psb_val($s, 'psb_kontak_kicker')) ?></p>
<h1><?= e(psb_val($s, 'psb_kontak_title')) ?></h1>
<div class="psb-card">
    <p><?= e($s['footer_address'] ?? '') ?></p>
    <p>
        <a href="tel:<?= e(preg_replace('/\s+/', '', $s['footer_phone'] ?? '')) ?>"><?= e($s['footer_phone'] ?? '') ?></a><br>
        <a href="mailto:<?= e($s['footer_email'] ?? '') ?>"><?= e($s['footer_email'] ?? '') ?></a>
    </p>
    <div class="psb-sosial">
        <?php if (!empty($s['footer_whatsapp'])): ?>
        <a href="<?= e($s['footer_whatsapp']) ?>" target="_blank" rel="noopener" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
        <?php endif; ?>
        <?php if (!empty($s['footer_facebook'])): ?>
        <a href="<?= e($s['footer_facebook']) ?>" target="_blank" rel="noopener" title="Facebook"><i class="bi bi-facebook"></i></a>
        <?php endif; ?>
        <?php if (!empty($s['footer_instagram'])): ?>
        <a href="<?= e($s['footer_instagram']) ?>" target="_blank" rel="noopener" title="Instagram"><i class="bi bi-instagram"></i></a>
        <?php endif; ?>
        <?php if (!empty($s['footer_youtube'])): ?>
        <a href="<?= e($s['footer_youtube']) ?>" target="_blank" rel="noopener" title="YouTube"><i class="bi bi-youtube"></i></a>
        <?php endif; ?>
    </div>
</div>
<?php
penerimaan_tutup();
