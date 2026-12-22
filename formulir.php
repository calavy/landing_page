<?php
declare(strict_types=1);

define('BASE_PATH', __DIR__);

if (!file_exists(BASE_PATH . '/config/database.php')) {
    die('Konfigurasi belum ada. Jalankan <a href="install.php">install.php</a> terlebih dahulu.');
}

require_once BASE_PATH . '/includes/bootstrap.php';
require_once BASE_PATH . '/includes/penerimaan_layout.php';
require_once BASE_PATH . '/includes/psb_whatsapp.php';

try {
    $s = content()->getSettings();
    content()->ensurePsbTables();
} catch (Throwable $e) {
    die('Database belum terpasang. <a href="install.php">Klik di sini untuk instalasi</a>.');
}

$galat = null;
$ok = false;
$posted = [
    'nama_wali' => '',
    'no_wa' => '',
    'nama_santri' => '',
    'umur' => '',
    'alamat' => '',
    'jenjang' => '',
    'catatan' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $galat = 'Sesi formulir kedaluwarsa. Muat ulang halaman.';
    } else {
        foreach ($posted as $k => $_) {
            $posted[$k] = trim((string) ($_POST[$k] ?? ''));
        }
        $umur = (int) $posted['umur'];
        if ($posted['nama_wali'] === '' || $posted['nama_santri'] === '') {
            $galat = 'Nama orang tua dan nama calon santri wajib diisi.';
        } elseif ($umur < 5 || $umur > 30) {
            $galat = 'Umur santri wajib diisi, antara 5 sampai 30 tahun.';
        } elseif ($posted['alamat'] === '') {
            $galat = 'Alamat wajib diisi.';
        } elseif (!preg_match('/^(0|62)?8\d{8,12}$/', preg_replace('/\D+/', '', $posted['no_wa']) ?? '')) {
            $galat = 'Nomor WhatsApp tidak valid.';
        } elseif (!in_array($posted['jenjang'], ['Muadalah', 'Wustho', 'Ulya'], true)) {
            $galat = 'Pilih jenjang.';
        } else {
            $id = content()->savePsbMinat([
                'nama_wali' => $posted['nama_wali'],
                'no_wa' => $posted['no_wa'],
                'nama_santri' => $posted['nama_santri'],
                'umur' => $umur,
                'alamat' => $posted['alamat'],
                'jenjang' => $posted['jenjang'],
                'catatan' => $posted['catatan'] !== '' ? $posted['catatan'] : null,
            ]);
            $row = content()->getPsbMinat($id);
            if ($row) {
                try {
                    psb_notify_pendaftaran($s, $row);
                } catch (Throwable $e) {
                    error_log('PSB WhatsApp: ' . $e->getMessage());
                }
            }
            $ok = true;
            $posted = [
                'nama_wali' => '',
                'no_wa' => '',
                'nama_santri' => '',
                'umur' => '',
                'alamat' => '',
                'jenjang' => '',
                'catatan' => '',
            ];
        }
    }
}

$siteName = $s['site_name'] ?? 'A.P.I Nailul Muna';
$siteLogo = asset_url($s['site_logo'] ?? '', 'assets/images/logo-nme.png');
penerimaan_buka('Formulir pendaftaran', $s, $siteName, $siteLogo);
?>
<p class="psb-kicker">Penerimaan Santri Baru</p>
<h1>Isi formulir pendaftaran</h1>
<?php if ($ok): ?>
<div class="psb-alert psb-alert-ok">Data terkirim. Panitia akan menghubungi lewat WhatsApp.</div>
<?php endif; ?>
<?php if ($galat): ?>
<div class="psb-alert psb-alert-danger"><?= e($galat) ?></div>
<?php endif; ?>
<form method="post" class="psb-card psb-form">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <label for="nama_santri">Nama calon santri</label>
    <input id="nama_santri" name="nama_santri" required value="<?= e($posted['nama_santri']) ?>">
    <label for="umur">Umur</label>
    <input id="umur" name="umur" type="number" min="5" max="30" required value="<?= e($posted['umur']) ?>">
    <label for="jenjang">Jenjang pendidikan</label>
    <select id="jenjang" name="jenjang" required>
        <option value="">Pilih jenjang</option>
        <?php foreach (['Muadalah', 'Wustho', 'Ulya'] as $j): ?>
        <option value="<?= e($j) ?>" <?= $posted['jenjang'] === $j ? 'selected' : '' ?>><?= e($j) ?></option>
        <?php endforeach; ?>
    </select>
    <label for="alamat">Alamat</label>
    <textarea id="alamat" name="alamat" rows="3" required><?= e($posted['alamat']) ?></textarea>
    <label for="nama_wali">Nama orang tua</label>
    <input id="nama_wali" name="nama_wali" required value="<?= e($posted['nama_wali']) ?>">
    <label for="no_wa">Nomor WhatsApp</label>
    <input id="no_wa" name="no_wa" required inputmode="tel" placeholder="08xxxxxxxxxx" value="<?= e($posted['no_wa']) ?>">
    <label for="catatan">Catatan (opsional)</label>
    <textarea id="catatan" name="catatan" rows="3"><?= e($posted['catatan']) ?></textarea>
    <div class="psb-actions">
        <button class="psb-btn psb-btn-gold" type="submit">Kirim formulir</button>
        <a class="psb-btn psb-btn-line" href="pendaftaran.php">Kembali</a>
    </div>
</form>
<?php
penerimaan_tutup();
