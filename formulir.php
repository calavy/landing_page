<?php
declare(strict_types=1);

define('BASE_PATH', __DIR__);

if (!file_exists(BASE_PATH . '/config/database.php')) {
    die('Konfigurasi belum ada. Jalankan <a href="install.php">install.php</a> terlebih dahulu.');
}

require_once BASE_PATH . '/includes/bootstrap.php';
require_once BASE_PATH . '/includes/psb_whatsapp.php';

try {
    $s = psb_apply_whatsapp_settings(content()->getSettings());
    content()->ensurePsbTables();
} catch (Throwable $e) {
    die('Database belum terpasang. <a href="install.php">Klik di sini untuk instalasi</a>.');
}

$fields = psb_formulir_fields($s);
$docs = psb_formulir_visible_docs($s);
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

        $umur = $posted['umur'] !== '' ? (int) $posted['umur'] : null;
        $need = static function (string $key) use ($fields, $posted): bool {
            return !empty($fields[$key]['visible']) && !empty($fields[$key]['required']) && $posted[$key] === '';
        };

        if ($need('nama_santri')) {
            $galat = $fields['nama_santri']['label'] . ' wajib diisi.';
        } elseif (!empty($fields['umur']['visible']) && !empty($fields['umur']['required']) && $posted['umur'] === '') {
            $galat = $fields['umur']['label'] . ' wajib diisi.';
        } elseif ($posted['umur'] !== '' && ($umur < 5 || $umur > 30)) {
            $galat = $fields['umur']['label'] . ' harus antara 5 sampai 30 tahun.';
        } elseif ($need('jenjang') || ($posted['jenjang'] !== '' && !in_array($posted['jenjang'], ['Muadalah', 'Wustho', 'Ulya'], true))) {
            $galat = 'Pilih ' . strtolower($fields['jenjang']['label']) . '.';
        } elseif ($need('alamat')) {
            $galat = $fields['alamat']['label'] . ' wajib diisi.';
        } elseif ($need('nama_wali')) {
            $galat = $fields['nama_wali']['label'] . ' wajib diisi.';
        } elseif ($need('no_wa')) {
            $galat = $fields['no_wa']['label'] . ' wajib diisi.';
        } elseif ($posted['no_wa'] !== '' && !preg_match('/^(0|62)?8\d{8,12}$/', preg_replace('/\D+/', '', $posted['no_wa']) ?? '')) {
            $galat = 'Nomor WhatsApp tidak valid.';
        } elseif ($need('catatan')) {
            $galat = $fields['catatan']['label'] . ' wajib diisi.';
        } else {
            $galat = psb_formulir_validate_uploads($docs);
        }

        if ($galat === null) {
            try {
                $id = content()->savePsbMinat([
                    'nama_wali' => $posted['nama_wali'],
                    'no_wa' => $posted['no_wa'],
                    'nama_santri' => $posted['nama_santri'] !== '' ? $posted['nama_santri'] : 'Tanpa nama',
                    'umur' => $umur,
                    'alamat' => $posted['alamat'],
                    'jenjang' => $posted['jenjang'],
                    'catatan' => $posted['catatan'] !== '' ? $posted['catatan'] : null,
                    'dokumen' => null,
                ]);
                $savedDocs = psb_formulir_store_uploads($id, $docs);
                if ($savedDocs !== []) {
                    try {
                        $savedDocs = psb_drive_store_pendaftar_docs(
                            $s,
                            $id,
                            $posted['nama_santri'] !== '' ? $posted['nama_santri'] : 'Tanpa nama',
                            $savedDocs
                        );
                    } catch (Throwable $e) {
                        error_log('PSB Drive: ' . $e->getMessage());
                    }
                    content()->updatePsbMinatDokumen($id, json_encode($savedDocs, JSON_UNESCAPED_UNICODE) ?: null);
                }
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
            } catch (Throwable $e) {
                $galat = $e->getMessage();
            }
        }
    }
}

$siteName = $s['site_name'] ?? 'A.P.I Nailul Muna';
$siteLogo = asset_url($s['site_logo'] ?? '', 'assets/images/logo-nme.png');
$judul = 'Formulir pendaftaran';
require BASE_PATH . '/includes/header-psb.php';

$label = static function (string $key) use ($fields): string {
    $text = $fields[$key]['label'];
    if (empty($fields[$key]['required'])) {
        $text .= ' (opsional)';
    }
    return $text;
};
$req = static function (string $key) use ($fields): string {
    return !empty($fields[$key]['required']) ? ' required' : '';
};
?>
<p class="psb-kicker">Penerimaan Santri Baru</p>
<h1>Isi formulir pendaftaran</h1>
<?php if ($ok): ?>
<div class="psb-alert psb-alert-ok">Data terkirim. Panitia akan menghubungi lewat WhatsApp.</div>
<?php endif; ?>
<?php if ($galat): ?>
<div class="psb-alert psb-alert-danger"><?= e($galat) ?></div>
<?php endif; ?>
<form method="post" class="psb-card psb-form" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <?php if (!empty($fields['nama_santri']['visible'])): ?>
    <label for="nama_santri"><?= e($label('nama_santri')) ?></label>
    <input id="nama_santri" name="nama_santri"<?= $req('nama_santri') ?> value="<?= e($posted['nama_santri']) ?>">
    <?php endif; ?>
    <?php if (!empty($fields['umur']['visible'])): ?>
    <label for="umur"><?= e($label('umur')) ?></label>
    <input id="umur" name="umur" type="number" min="5" max="30"<?= $req('umur') ?> value="<?= e($posted['umur']) ?>">
    <?php endif; ?>
    <?php if (!empty($fields['jenjang']['visible'])): ?>
    <label for="jenjang"><?= e($label('jenjang')) ?></label>
    <select id="jenjang" name="jenjang"<?= $req('jenjang') ?>>
        <option value="">Pilih jenjang</option>
        <?php foreach (['Muadalah', 'Wustho', 'Ulya'] as $j): ?>
        <option value="<?= e($j) ?>" <?= $posted['jenjang'] === $j ? 'selected' : '' ?>><?= e($j) ?></option>
        <?php endforeach; ?>
    </select>
    <?php endif; ?>
    <?php if (!empty($fields['alamat']['visible'])): ?>
    <label for="alamat"><?= e($label('alamat')) ?></label>
    <textarea id="alamat" name="alamat" rows="3"<?= $req('alamat') ?>><?= e($posted['alamat']) ?></textarea>
    <?php endif; ?>
    <?php if (!empty($fields['nama_wali']['visible'])): ?>
    <label for="nama_wali"><?= e($label('nama_wali')) ?></label>
    <input id="nama_wali" name="nama_wali"<?= $req('nama_wali') ?> value="<?= e($posted['nama_wali']) ?>">
    <?php endif; ?>
    <?php if (!empty($fields['no_wa']['visible'])): ?>
    <label for="no_wa"><?= e($label('no_wa')) ?></label>
    <input id="no_wa" name="no_wa"<?= $req('no_wa') ?> inputmode="tel" placeholder="08xxxxxxxxxx" value="<?= e($posted['no_wa']) ?>">
    <?php endif; ?>
    <?php if (!empty($fields['catatan']['visible'])): ?>
    <label for="catatan"><?= e($label('catatan')) ?></label>
    <textarea id="catatan" name="catatan" rows="3"<?= $req('catatan') ?>><?= e($posted['catatan']) ?></textarea>
    <?php endif; ?>

    <?php if ($docs !== []): ?>
    <h2 class="psb-form-docs-title">Dokumen pendaftaran</h2>
    <p class="psb-form-docs-lead">Unggah berkas sesuai ketentuan. Ukuran tiap file maksimal 5 MB.</p>
    <?php foreach ($docs as $doc): ?>
    <label for="dokumen_<?= e($doc['key']) ?>"><?= e($doc['label']) ?><?= empty($doc['required']) ? ' (opsional)' : '' ?></label>
    <input id="dokumen_<?= e($doc['key']) ?>" type="file" name="dokumen[<?= e($doc['key']) ?>]" accept="<?= e(psb_formulir_accept_attr($doc['accept'])) ?>"<?= !empty($doc['required']) ? ' required' : '' ?>>
    <p class="psb-form-file-hint">Format: <?= e(psb_formulir_accept_label($doc['accept'])) ?></p>
    <?php endforeach; ?>
    <?php endif; ?>

    <div class="psb-actions">
        <button class="psb-btn psb-btn-gold" type="submit">Kirim formulir</button>
        <a class="psb-btn psb-btn-line" href="pendaftaran.php">Kembali</a>
    </div>
</form>
<?php
require BASE_PATH . '/includes/footer.php';
