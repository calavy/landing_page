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
} catch (Throwable $e) {
    die('Database belum terpasang. <a href="install.php">Klik di sini untuk instalasi</a>.');
}

$siteName = $s['site_name'] ?? 'A.P.I Nailul Muna';
$siteLogo = asset_url($s['site_logo'] ?? '', 'assets/images/logo-nme.png');
$baris = [
    'Muadalah' => trim((string) ($s['biaya_muadalah'] ?? 'Rp 150.000')),
    'Wustho' => trim((string) ($s['biaya_wustho'] ?? 'Rp 150.000')),
    'Ulya' => trim((string) ($s['biaya_ulya'] ?? 'Rp 150.000')),
];
$catatan = trim((string) ($s['biaya_catatan'] ?? 'Nominal dapat berubah sesuai keputusan pondok. Konfirmasi ke panitia bila perlu.'));
$rekening = trim((string) ($s['biaya_rekening'] ?? ''));

penerimaan_buka('Informasi biaya', $s, $siteName, $siteLogo);
?>
<p class="psb-kicker">Penerimaan Santri Baru</p>
<h1>Informasi biaya</h1>
<div class="psb-card">
    <h2>Biaya pendaftaran</h2>
    <ul class="psb-syarat">
        <?php foreach ($baris as $jenjang => $nominal): ?>
        <li><?= e($jenjang) ?>: <strong><?= e($nominal !== '' ? $nominal : '-') ?></strong></li>
        <?php endforeach; ?>
    </ul>
    <?php if ($rekening !== ''): ?>
    <p><?= nl2br(e($rekening)) ?></p>
    <?php endif; ?>
    <?php if ($catatan !== ''): ?>
    <p><?= nl2br(e($catatan)) ?></p>
    <?php endif; ?>
</div>
<div class="psb-actions">
    <a class="psb-btn psb-btn-gold" href="formulir.php">Isi formulir</a>
    <a class="psb-btn psb-btn-line" href="pendaftaran.php">Halaman penerimaan</a>
</div>
<?php
penerimaan_tutup();
