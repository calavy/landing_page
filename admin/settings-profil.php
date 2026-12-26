<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';

$s = content()->getSettings();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    try {
        if (has_file_upload('about_file')) {
            $img = handle_upload('about_file', 'images', $s['about_image'] ?? null);
        } elseif (!empty($_POST['remove_about_image'])) {
            delete_upload($s['about_image'] ?? null);
            $img = '';
        } elseif (!empty($_POST['about_image_url'])) {
            $img = trim($_POST['about_image_url']);
        } else {
            $img = $s['about_image'] ?? '';
        }
        content()->saveSettings([
            'about_subtitle' => trim($_POST['about_subtitle'] ?? ''),
            'about_title' => trim($_POST['about_title'] ?? ''),
            'about_text' => trim($_POST['about_text'] ?? ''),
            'about_image' => (string) $img,
            'visimisi_subtitle' => trim($_POST['visimisi_subtitle'] ?? ''),
            'visimisi_title' => trim($_POST['visimisi_title'] ?? ''),
            'visi_text' => trim($_POST['visi_text'] ?? ''),
            'misi_text' => trim($_POST['misi_text'] ?? ''),
        ]);
        flash('success', 'Sekilas Tentang & Visi Misi berhasil disimpan.');
        redirect('settings-profil.php');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
}

$s = content()->getSettings();
$siteName = $s['site_name'] ?? 'A.P.I Nailul Muna';
admin_header('Sekilas Tentang & Visi Misi');
?>
<form method="post" enctype="multipart/form-data">
    <?php csrf_field(); ?>
    <div class="card card-admin mb-4">
        <div class="card-body">
            <h6 class="text-success border-bottom pb-2 mb-3">Sekilas Tentang</h6>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Label kecil (di atas judul)</label>
                    <input type="text" name="about_subtitle" class="form-control" value="<?= e($s['about_subtitle'] ?? 'Sekilas Tentang') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Judul</label>
                    <input type="text" name="about_title" class="form-control" value="<?= e($s['about_title'] ?? $siteName) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Isi / Deskripsi singkat</label>
                    <textarea name="about_text" class="form-control" rows="6"><?= e($s['about_text'] ?? '') ?></textarea>
                    <small class="text-muted">Tekan Enter untuk membuat baris/paragraf baru.</small>
                </div>
                <div class="col-md-6">
                    <label class="form-label">URL Foto (opsional)</label>
                    <input type="url" name="about_image_url" class="form-control" value="<?= preg_match('#^https?://#', $s['about_image'] ?? '') ? e($s['about_image']) : '' ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Upload Foto (opsional)</label>
                    <input type="file" name="about_file" class="form-control" accept="image/jpeg,image/png,image/webp">
                    <?php if (!empty($s['about_image'])): ?>
                    <img src="<?= e(asset_url($s['about_image'])) ?>" class="preview-thumb mt-2" alt="">
                    <div class="form-check mt-2">
                        <input type="checkbox" name="remove_about_image" value="1" class="form-check-input" id="removeAbout">
                        <label class="form-check-label" for="removeAbout">Hapus foto (teks tampil di tengah)</label>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-admin">
        <div class="card-body">
            <h6 class="text-success border-bottom pb-2 mb-3">Visi &amp; Misi</h6>
            <div class="alert alert-info small py-2">Visi &amp; Misi ini juga tampil di halaman Penerimaan Santri Baru.</div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Label kecil (di atas judul)</label>
                    <input type="text" name="visimisi_subtitle" class="form-control" value="<?= e($s['visimisi_subtitle'] ?? 'Arah & Tujuan') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Judul</label>
                    <input type="text" name="visimisi_title" class="form-control" value="<?= e($s['visimisi_title'] ?? 'Visi & Misi') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Visi</label>
                    <textarea name="visi_text" class="form-control" rows="3"><?= e($s['visi_text'] ?? '') ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Misi</label>
                    <textarea name="misi_text" class="form-control" rows="6"><?= e($s['misi_text'] ?? '') ?></textarea>
                    <small class="text-muted">Tulis satu poin misi per baris agar tampil sebagai daftar bernomor.</small>
                </div>
            </div>
            <button type="submit" class="btn btn-success mt-3">Simpan</button>
            <a href="../index.php#profil" target="_blank" class="btn btn-outline-secondary mt-3 ms-2">Preview</a>
        </div>
    </div>
</form>
<?php admin_footer(); ?>
