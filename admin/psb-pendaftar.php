<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/includes/psb_whatsapp.php';
require_once dirname(__DIR__) . '/includes/psb_export.php';
require_once dirname(__DIR__) . '/includes/psb_surat.php';

content()->ensurePsbTables();
$s = content()->getSettings();

if (isset($_GET['delete']) && verify_csrf($_GET['token'] ?? '')) {
    content()->deletePsbMinat((int) $_GET['delete']);
    flash('success', 'Data pendaftar dihapus.');
    redirect('psb-pendaftar.php');
}

if (isset($_GET['terima']) && verify_csrf($_GET['token'] ?? '')) {
    content()->setPsbMinatStatus((int) $_GET['terima'], 'diterima');
    flash('success', 'Santri ditandai diterima.');
    redirect('psb-pendaftar.php');
}

if (isset($_GET['batal']) && verify_csrf($_GET['token'] ?? '')) {
    content()->setPsbMinatStatus((int) $_GET['batal'], 'daftar');
    flash('success', 'Status diterima dibatalkan.');
    redirect('psb-pendaftar.php');
}

if (isset($_GET['pdf'])) {
    $row = content()->getPsbMinat((int) $_GET['pdf']);
    if (!$row || ($row['status'] ?? '') !== 'diterima') {
        flash('error', 'PDF hanya tersedia untuk santri yang sudah diterima.');
        redirect('psb-pendaftar.php');
    }
    psb_download_surat_pdf($row, $s);
}

if (isset($_GET['export'])) {
    $diterima = content()->listPsbMinatDiterima();
    $stamp = date('Ymd');
    if ($_GET['export'] === 'csv') {
        psb_download_csv($diterima, 'santri-diterima-' . $stamp . '.csv');
    }
    if ($_GET['export'] === 'xlsx') {
        psb_download_xlsx($diterima, 'santri-diterima-' . $stamp . '.xlsx');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $token = trim((string) ($_POST['psb_fonnte_token'] ?? ''));
    if ($token === '') {
        $token = (string) ($s['psb_fonnte_token'] ?? '');
    }
    $recipients = trim((string) ($_POST['psb_wa_recipients'] ?? ''));
    $templatePanitia = trim((string) ($_POST['psb_wa_template_panitia'] ?? ''));
    $templatePendaftar = trim((string) ($_POST['psb_wa_template_pendaftar'] ?? ''));
    content()->saveSettings([
        'psb_wa_enabled' => isset($_POST['psb_wa_enabled']) ? '1' : '0',
        'psb_wa_notify_pendaftar' => isset($_POST['psb_wa_notify_pendaftar']) ? '1' : '0',
        'psb_fonnte_token' => $token,
        'psb_wa_recipients' => $recipients,
        'psb_wa_template_panitia' => $templatePanitia !== '' ? $templatePanitia : psb_wa_default_template('panitia'),
        'psb_wa_template_pendaftar' => $templatePendaftar !== '' ? $templatePendaftar : psb_wa_default_template('pendaftar'),
    ]);
    flash('success', 'Pengaturan WhatsApp disimpan.');
    redirect('psb-pendaftar.php');
}

$s = content()->getSettings();
$daftar = content()->listPsbMinat();
$diterimaCount = count(content()->listPsbMinatDiterima());
$recipientCount = count(psb_wa_recipient_list((string) ($s['psb_wa_recipients'] ?? '')));
$notifyPendaftar = ($s['psb_wa_notify_pendaftar'] ?? '1') === '1';
$templatePanitia = psb_wa_template($s, 'panitia');
$templatePendaftar = psb_wa_template($s, 'pendaftar');
admin_header('Data Santri PSB');
?>
<p class="text-muted small mb-3">Setiap bagian bisa diciutkan. Klik judul untuk membuka bagian yang ingin diolah.</p>
<div class="psb-admin-section-toolbar">
    <button type="button" class="btn btn-outline-secondary btn-sm" data-psb-sections="open">Buka semua</button>
    <button type="button" class="btn btn-outline-secondary btn-sm" data-psb-sections="close">Ciutkan semua</button>
</div>
<div class="card card-admin mb-4 psb-admin-section" id="wa">
    <div class="card-body">
        <h6 class="mb-3">Otomatisasi WhatsApp Fonnte</h6>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" name="psb_wa_enabled" value="1" id="psb_wa_enabled" <?= ($s['psb_wa_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                <label class="form-check-label" for="psb_wa_enabled">Kirim WhatsApp otomatis saat ada pendaftar baru</label>
            </div>
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" name="psb_wa_notify_pendaftar" value="1" id="psb_wa_notify_pendaftar" <?= $notifyPendaftar ? 'checked' : '' ?>>
                <label class="form-check-label" for="psb_wa_notify_pendaftar">Kirim juga ke WhatsApp pendaftar</label>
            </div>
            <div class="mb-3">
                <label class="form-label">Token Fonnte</label>
                <input type="password" class="form-control" name="psb_fonnte_token" value="" placeholder="<?= !empty($s['psb_fonnte_token']) ? 'Token sudah tersimpan. Isi hanya jika ingin mengganti.' : 'Masukkan token Fonnte' ?>" autocomplete="off">
            </div>
            <div class="mb-3">
                <label class="form-label">Nomor panitia penerima</label>
                <textarea class="form-control" name="psb_wa_recipients" rows="4" placeholder="08xxxxxxxxxx&#10;08yyyyyyyyyy"><?= e((string) ($s['psb_wa_recipients'] ?? '')) ?></textarea>
                <div class="form-text">Satu nomor per baris. Bisa lebih dari 1. Saat ini <?= (int) $recipientCount ?> nomor panitia.</div>
            </div>
            <div class="mb-3">
                <label class="form-label">Teks WhatsApp untuk panitia</label>
                <textarea class="form-control" name="psb_wa_template_panitia" rows="8"><?= e($templatePanitia) ?></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Teks WhatsApp untuk pendaftar</label>
                <textarea class="form-control" name="psb_wa_template_pendaftar" rows="8"><?= e($templatePendaftar) ?></textarea>
                <div class="form-text">Placeholder: {nama_santri}, {umur}, {jenjang}, {alamat}, {nama_orang_tua}, {tanggal_daftar}, {no_wa}</div>
            </div>
            <button class="btn btn-success" type="submit">Simpan pengaturan WhatsApp</button>
        </form>
    </div>
</div>

<div class="card card-admin psb-admin-section" id="daftar">
    <div class="card-body p-0">
        <div class="p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h6 class="mb-0">Santri yang sudah daftar</h6>
                <div class="text-muted small"><?= count($daftar) ?> pendaftar · <?= (int) $diterimaCount ?> sudah diterima</div>
            </div>
            <div class="d-flex gap-2">
                <a class="btn btn-sm btn-outline-success" href="?export=xlsx">Unduh XLSX</a>
                <a class="btn btn-sm btn-outline-success" href="?export=csv">Unduh CSV</a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Tanggal daftar</th>
                        <th>Nama santri</th>
                        <th>Umur</th>
                        <th>Jenjang</th>
                        <th>Alamat</th>
                        <th>Nama orang tua</th>
                        <th>WhatsApp</th>
                        <th>Dokumen</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($daftar === []): ?>
                <tr><td colspan="10" class="text-muted p-3">Belum ada data.</td></tr>
                <?php endif; ?>
                <?php foreach ($daftar as $row): ?>
                <?php $isDiterima = ($row['status'] ?? '') === 'diterima'; ?>
                <tr>
                    <td><?= e(psb_wa_format_tanggal((string) ($row['created_at'] ?? ''))) ?></td>
                    <td>
                        <?= e((string) $row['nama_santri']) ?>
                        <?php if (!empty($row['catatan'])): ?><br><small class="text-muted"><?= e((string) $row['catatan']) ?></small><?php endif; ?>
                    </td>
                    <td><?= e((string) ($row['umur'] ?? '-')) ?></td>
                    <td><?= e((string) $row['jenjang']) ?></td>
                    <td><?= e((string) ($row['alamat'] ?? '-')) ?></td>
                    <td><?= e((string) $row['nama_wali']) ?></td>
                    <td><?= e((string) $row['no_wa']) ?></td>
                    <td>
                        <?php
                        $savedDocs = psb_formulir_saved_docs(isset($row['dokumen']) ? (string) $row['dokumen'] : null);
                        $docLabels = [];
                        foreach (psb_formulir_docs($s) as $docCfg) {
                            $docLabels[$docCfg['key']] = $docCfg['label'];
                        }
                        ?>
                        <?php if ($savedDocs === []): ?>
                        <span class="text-muted">-</span>
                        <?php else: ?>
                        <div class="d-flex flex-column gap-1">
                            <?php foreach ($savedDocs as $docKey => $docFile): ?>
                            <a href="psb-dokumen.php?id=<?= (int) $row['id'] ?>&doc=<?= e($docKey) ?>" target="_blank" rel="noopener"><?= e($docLabels[$docKey] ?? $docKey) ?></a>
                            <?php if (!empty($docFile['drive_id'])): ?><small class="text-success">Drive</small><?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($isDiterima): ?>
                        <span class="badge text-bg-success">Diterima</span>
                        <?php else: ?>
                        <span class="badge text-bg-secondary">Daftar</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <?php if ($isDiterima): ?>
                        <a class="btn btn-sm btn-outline-primary" href="?pdf=<?= (int) $row['id'] ?>">PDF</a>
                        <a class="btn btn-sm btn-outline-secondary" href="?batal=<?= (int) $row['id'] ?>&token=<?= e(csrf_token()) ?>">Batal</a>
                        <?php else: ?>
                        <a class="btn btn-sm btn-success" href="?terima=<?= (int) $row['id'] ?>&token=<?= e(csrf_token()) ?>">Terima</a>
                        <?php endif; ?>
                        <a class="btn btn-sm btn-outline-danger" href="?delete=<?= (int) $row['id'] ?>&token=<?= e(csrf_token()) ?>" onclick="return confirm('Hapus data ini?')">Hapus</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="p-3 text-muted small">Unduhan XLSX dan CSV berisi daftar santri yang sudah diterima.</div>
    </div>
</div>
<script src="assets/psb-sections.js?v=<?= e((string) filemtime(__DIR__ . '/assets/psb-sections.js')) ?>"></script>
<?php admin_footer(); ?>
