<?php
declare(strict_types=1);

define('BASE_PATH', __DIR__);

if (!file_exists(BASE_PATH . '/config/database.php')) {
    die('Konfigurasi belum ada. Jalankan <a href="install.php">install.php</a> terlebih dahulu.');
}

require_once BASE_PATH . '/includes/bootstrap.php';

try {
    $s = psb_apply_whatsapp_settings(content()->getSettings());
} catch (Throwable $e) {
    die('Database belum terpasang. <a href="install.php">Klik di sini untuk instalasi</a>.');
}

$siteName = $s['site_name'] ?? 'A.P.I Nailul Muna';
$siteLogo = asset_url($s['site_logo'] ?? '', 'assets/images/logo-nme.png');
$biayaGroups = psb_biaya_groups($s);
$jenjangTotals = psb_biaya_jenjang_totals($biayaGroups);
$sharedTotal = psb_biaya_shared_total($biayaGroups);
$catatan = trim((string) ($s['biaya_catatan'] ?? 'Nominal dapat berubah sesuai keputusan pondok. Konfirmasi ke panitia bila perlu.'));
$rekening = trim((string) ($s['biaya_rekening'] ?? ''));

$judul = 'Informasi biaya';
require BASE_PATH . '/includes/header-psb.php';
?>
<p class="psb-kicker">Penerimaan Santri Baru</p>
<h1>Informasi biaya</h1>
<?php if ($jenjangTotals !== []): ?>
<div class="psb-biaya-summary">
    <h2>Total per jenjang</h2>
    <div class="psb-biaya-summary-grid">
        <?php foreach ($jenjangTotals as $jenjang): ?>
        <article class="psb-biaya-summary-card" style="--biaya-color: <?= e($jenjang['color']) ?>">
            <span><?= e($jenjang['title']) ?></span>
            <strong><?= e(psb_biaya_format_rupiah($jenjang['total'])) ?></strong>
            <small>Pendaftaran <?= e(psb_biaya_format_rupiah($sharedTotal)) ?> + bulanan <?= e(psb_biaya_format_rupiah($jenjang['monthly'])) ?></small>
        </article>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
<?php foreach ($biayaGroups as $group): ?>
    <?php
    if (empty($group['visible'])) {
        continue;
    }
    $visibleItems = array_values(array_filter(
        $group['items'],
        static fn(array $item): bool => !empty($item['visible'])
    ));
    if ($visibleItems === []) {
        continue;
    }
    $color = psb_biaya_hex((string) $group['color']);
    $total = psb_biaya_group_total($visibleItems);
    $isJenjang = psb_biaya_role($group) === 'jenjang';
    $jenjangTotal = $isJenjang ? $sharedTotal + ($total ?? 0) : null;
    ?>
<div class="psb-biaya-group" style="--biaya-color: <?= e($color) ?>">
    <table class="psb-biaya-table">
        <thead>
            <tr>
                <th colspan="2"><?= e($isJenjang ? 'BULANAN ' . $group['title'] : $group['title']) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($visibleItems as $item): ?>
            <tr>
                <td><?= e($item['name']) ?></td>
                <td><?= e($item['detail'] !== '' ? $item['detail'] : '-') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <?php if ($total !== null): ?>
        <tfoot>
            <tr>
                <th>TOTAL</th>
                <th><?= e(psb_biaya_format_rupiah($total)) ?></th>
            </tr>
            <?php if ($jenjangTotal !== null): ?>
            <tr>
                <th>TOTAL <?= e($group['title']) ?></th>
                <th><?= e(psb_biaya_format_rupiah($jenjangTotal)) ?></th>
            </tr>
            <?php endif; ?>
        </tfoot>
        <?php endif; ?>
    </table>
</div>
<?php endforeach; ?>
<?php if ($rekening !== '' || $catatan !== ''): ?>
<div class="psb-card">
    <?php if ($rekening !== ''): ?>
    <p><?= nl2br(e($rekening)) ?></p>
    <?php endif; ?>
    <?php if ($catatan !== ''): ?>
    <p><?= nl2br(e($catatan)) ?></p>
    <?php endif; ?>
</div>
<?php endif; ?>
<div class="psb-actions">
    <a class="psb-btn psb-btn-gold" href="formulir.php">Isi formulir</a>
    <a class="psb-btn psb-btn-line" href="pendaftaran.php">Halaman penerimaan</a>
</div>
<?php
require BASE_PATH . '/includes/footer.php';
