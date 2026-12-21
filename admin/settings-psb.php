<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';

content()->ensurePsbTables();
content()->ensureGalleryTypes();
$s = content()->getSettings();

if (isset($_GET['delete']) && verify_csrf($_GET['token'] ?? '')) {
    content()->deletePsbMinat((int) $_GET['delete']);
    flash('success', 'Data pendaftar dihapus.');
    redirect('settings-psb.php');
}

if (isset($_GET['hapus_foto']) && verify_csrf($_GET['token'] ?? '')) {
    content()->deleteGallery((int) $_GET['hapus_foto']);
    flash('success', 'Foto galeri dihapus.');
    redirect('settings-psb.php#galeri');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    if (isset($_POST['simpan_tampilan'])) {
        try {
            $oldImg = $s['psb_hero_image'] ?? '';
            if (isset($_POST['hapus_latar'])) {
                $bg = '';
            } else {
                $bg = handle_upload('psb_hero_file', 'images', $oldImg !== '' ? $oldImg : null);
                if (!empty($_POST['psb_hero_url'])) {
                    $bg = trim((string) $_POST['psb_hero_url']);
                }
            }
            content()->saveSettings([
                'psb_hero_image' => (string) ($bg ?? $oldImg),
                'psb_hero_height' => (string) max(160, min(520, (int) ($_POST['psb_hero_height'] ?? 280))),
                'psb_hero_overlay' => (string) max(0, min(80, (int) ($_POST['psb_hero_overlay'] ?? 50))),
                'psb_hero_position' => in_array($_POST['psb_hero_position'] ?? '', ['top', 'center', 'bottom'], true)
                    ? (string) $_POST['psb_hero_position'] : 'center',
                'psb_hero_kicker' => trim((string) ($_POST['psb_hero_kicker'] ?? '')),
                'psb_hero_title' => trim((string) ($_POST['psb_hero_title'] ?? '')),
                'psb_hero_lead' => trim((string) ($_POST['psb_hero_lead'] ?? '')),
                'psb_header_tag' => trim((string) ($_POST['psb_header_tag'] ?? '')),
            ]);
            flash('success', 'Tampilan bagian atas disimpan.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('settings-psb.php');
    }

    if (isset($_POST['simpan_isi'])) {
        content()->saveSettings([
            'psb_cta_form_title' => trim((string) ($_POST['psb_cta_form_title'] ?? '')),
            'psb_cta_form_text' => trim((string) ($_POST['psb_cta_form_text'] ?? '')),
            'psb_cta_form_btn' => trim((string) ($_POST['psb_cta_form_btn'] ?? '')),
            'psb_cta_biaya_title' => trim((string) ($_POST['psb_cta_biaya_title'] ?? '')),
            'psb_cta_biaya_text' => trim((string) ($_POST['psb_cta_biaya_text'] ?? '')),
            'psb_cta_biaya_btn' => trim((string) ($_POST['psb_cta_biaya_btn'] ?? '')),
            'psb_program_kicker' => trim((string) ($_POST['psb_program_kicker'] ?? '')),
            'psb_program_title' => trim((string) ($_POST['psb_program_title'] ?? '')),
            'psb_kajian_title' => trim((string) ($_POST['psb_kajian_title'] ?? '')),
            'psb_kajian_items' => trim((string) ($_POST['psb_kajian_items'] ?? '')),
            'psb_ekstra_title' => trim((string) ($_POST['psb_ekstra_title'] ?? '')),
            'psb_ekstra_items' => trim((string) ($_POST['psb_ekstra_items'] ?? '')),
            'psb_sarana_kicker' => trim((string) ($_POST['psb_sarana_kicker'] ?? '')),
            'psb_sarana_title' => trim((string) ($_POST['psb_sarana_title'] ?? '')),
            'psb_sarana_items' => trim((string) ($_POST['psb_sarana_items'] ?? '')),
            'psb_galeri_kicker' => trim((string) ($_POST['psb_galeri_kicker'] ?? '')),
            'psb_galeri_title' => trim((string) ($_POST['psb_galeri_title'] ?? '')),
            'psb_galeri_lead' => trim((string) ($_POST['psb_galeri_lead'] ?? '')),
            'psb_galeri_empty' => trim((string) ($_POST['psb_galeri_empty'] ?? '')),
            'psb_visi_kicker' => trim((string) ($_POST['psb_visi_kicker'] ?? '')),
            'psb_visi_title' => trim((string) ($_POST['psb_visi_title'] ?? '')),
            'visi_text' => trim((string) ($_POST['visi_text'] ?? '')),
            'misi_text' => trim((string) ($_POST['misi_text'] ?? '')),
            'psb_kontak_kicker' => trim((string) ($_POST['psb_kontak_kicker'] ?? '')),
            'psb_kontak_title' => trim((string) ($_POST['psb_kontak_title'] ?? '')),
            'footer_address' => trim((string) ($_POST['footer_address'] ?? '')),
            'footer_phone' => trim((string) ($_POST['footer_phone'] ?? '')),
            'footer_email' => trim((string) ($_POST['footer_email'] ?? '')),
            'footer_whatsapp' => trim((string) ($_POST['footer_whatsapp'] ?? '')),
            'footer_facebook' => trim((string) ($_POST['footer_facebook'] ?? '')),
            'footer_instagram' => trim((string) ($_POST['footer_instagram'] ?? '')),
            'footer_youtube' => trim((string) ($_POST['footer_youtube'] ?? '')),
            'psb_footer_text' => trim((string) ($_POST['psb_footer_text'] ?? '')),
        ]);
        flash('success', 'Isi halaman penerimaan disimpan.');
        redirect('settings-psb.php#isi');
    }

    if (isset($_POST['simpan_galeri'])) {
        try {
            $img = handle_upload('image_file', 'images', null);
            if (!empty($_POST['image_url'])) {
                $img = trim((string) $_POST['image_url']);
            }
            if (!$img) {
                throw new RuntimeException('Unggah foto atau isi URL gambar.');
            }
            content()->saveGallery([
                'gallery_type' => 'penerimaan',
                'title' => trim((string) ($_POST['title'] ?? '')) ?: 'Foto pondok',
                'image_path' => $img,
                'sort_order' => (int) ($_POST['sort_order'] ?? 0),
                'is_active' => 1,
            ], null);
            flash('success', 'Foto galeri ditambahkan.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('settings-psb.php#galeri');
    }

    if (isset($_POST['simpan_biaya'])) {
        content()->saveSettings([
            'biaya_muadalah' => trim($_POST['biaya_muadalah'] ?? ''),
            'biaya_wustho' => trim($_POST['biaya_wustho'] ?? ''),
            'biaya_ulya' => trim($_POST['biaya_ulya'] ?? ''),
            'biaya_rekening' => trim($_POST['biaya_rekening'] ?? ''),
            'biaya_catatan' => trim($_POST['biaya_catatan'] ?? ''),
        ]);
        flash('success', 'Informasi biaya disimpan.');
        redirect('settings-psb.php');
    }
}

$s = content()->getSettings();
$daftar = content()->listPsbMinat();
$fotoPenerimaan = content()->allGallery('penerimaan');
$heroPreview = asset_url($s['psb_hero_image'] ?? '');
$visiEdit = trim((string) ($s['visi_text'] ?? ''));
if ($visiEdit === '') {
    $visiEdit = trim((string) ($s['muassis_vision'] ?? ''));
}
$misiEdit = trim((string) ($s['misi_text'] ?? ''));
if ($misiEdit === '') {
    $misiEdit = 'Mendidik santri yang tafaqquh fiddin, berakhlakul karimah, mandiri, dan melek teknologi melalui kurikulum diniyah, tahfidz, dan pembiasaan adab pesantren.';
}
admin_header('Penerimaan Santri Baru');
?>
<p class="text-muted small mb-3">
    Ubah semua teks halaman penerimaan di sini.
    Foto kegiatan/fasilitas lewat kartu Galeri di bawah atau menu
    <a href="gallery.php?type=penerimaan">Galeri Foto → Penerimaan</a>.
    <a href="../pendaftaran.php" target="_blank" rel="noopener">Lihat halaman</a>
</p>

<div class="card card-admin mb-4">
    <div class="card-body">
        <h6>Tampilan bagian atas</h6>
        <form method="post" enctype="multipart/form-data">
            <?php csrf_field(); ?>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Teks kecil di header</label>
                    <input class="form-control" name="psb_header_tag" value="<?= e(psb_val($s, 'psb_header_tag')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Label banner</label>
                    <input class="form-control" name="psb_hero_kicker" value="<?= e(psb_val($s, 'psb_hero_kicker')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Judul banner</label>
                    <input class="form-control" name="psb_hero_title" value="<?= e(psb_val($s, 'psb_hero_title')) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Teks pengantar</label>
                    <textarea class="form-control" name="psb_hero_lead" rows="2"><?= e(psb_val($s, 'psb_hero_lead')) ?></textarea>
                </div>
                <div class="col-md-8">
                    <label class="form-label">URL gambar latar</label>
                    <input type="url" class="form-control" name="psb_hero_url" placeholder="https://..." value="<?= preg_match('#^https?://#', $s['psb_hero_image'] ?? '') ? e((string) $s['psb_hero_image']) : '' ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Atau unggah gambar</label>
                    <input type="file" class="form-control" name="psb_hero_file" accept="image/*">
                </div>
                <?php if ($heroPreview): ?>
                <div class="col-12">
                    <img src="<?= e($heroPreview) ?>" class="preview-thumb" alt="Latar saat ini">
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="hapus_latar" value="1" id="hapus_latar">
                        <label class="form-check-label" for="hapus_latar">Hapus gambar latar</label>
                    </div>
                </div>
                <?php endif; ?>
                <div class="col-md-4">
                    <label class="form-label">Tinggi banner (px)</label>
                    <input type="number" class="form-control" name="psb_hero_height" min="160" max="520" value="<?= e((string) ($s['psb_hero_height'] ?? '280')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Gelap overlay (0–80)</label>
                    <input type="number" class="form-control" name="psb_hero_overlay" min="0" max="80" value="<?= e((string) ($s['psb_hero_overlay'] ?? '50')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Posisi foto</label>
                    <?php $pos = $s['psb_hero_position'] ?? 'center'; ?>
                    <select class="form-select" name="psb_hero_position">
                        <option value="top" <?= $pos === 'top' ? 'selected' : '' ?>>Atas</option>
                        <option value="center" <?= $pos === 'center' ? 'selected' : '' ?>>Tengah</option>
                        <option value="bottom" <?= $pos === 'bottom' ? 'selected' : '' ?>>Bawah</option>
                    </select>
                </div>
            </div>
            <button class="btn btn-success mt-3" type="submit" name="simpan_tampilan" value="1">Simpan tampilan atas</button>
        </form>
    </div>
</div>

<div class="card card-admin mb-4" id="isi">
    <div class="card-body">
        <h6>Isi halaman penerimaan</h6>
        <p class="text-muted small">Daftar program, sarana, dan sejenisnya: satu baris untuk satu item.</p>
        <form method="post">
            <?php csrf_field(); ?>
            <h6 class="mt-3">Kartu formulir &amp; biaya</h6>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Judul formulir</label><input class="form-control" name="psb_cta_form_title" value="<?= e(psb_val($s, 'psb_cta_form_title')) ?>"></div>
                <div class="col-md-4"><label class="form-label">Teks tombol formulir</label><input class="form-control" name="psb_cta_form_btn" value="<?= e(psb_val($s, 'psb_cta_form_btn')) ?>"></div>
                <div class="col-md-4"><label class="form-label">Judul biaya</label><input class="form-control" name="psb_cta_biaya_title" value="<?= e(psb_val($s, 'psb_cta_biaya_title')) ?>"></div>
                <div class="col-md-6"><label class="form-label">Teks kartu formulir</label><textarea class="form-control" name="psb_cta_form_text" rows="2"><?= e(psb_val($s, 'psb_cta_form_text')) ?></textarea></div>
                <div class="col-md-6"><label class="form-label">Teks kartu biaya</label><textarea class="form-control" name="psb_cta_biaya_text" rows="2"><?= e(psb_val($s, 'psb_cta_biaya_text')) ?></textarea></div>
                <div class="col-md-6"><label class="form-label">Teks tombol biaya</label><input class="form-control" name="psb_cta_biaya_btn" value="<?= e(psb_val($s, 'psb_cta_biaya_btn')) ?>"></div>
            </div>

            <h6 class="mt-4">Program</h6>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Label</label><input class="form-control" name="psb_program_kicker" value="<?= e(psb_val($s, 'psb_program_kicker')) ?>"></div>
                <div class="col-md-8"><label class="form-label">Judul</label><input class="form-control" name="psb_program_title" value="<?= e(psb_val($s, 'psb_program_title')) ?>"></div>
                <div class="col-md-6">
                    <label class="form-label">Judul program kajian</label>
                    <input class="form-control" name="psb_kajian_title" value="<?= e(psb_val($s, 'psb_kajian_title')) ?>">
                    <label class="form-label mt-2">Isi program kajian</label>
                    <textarea class="form-control" name="psb_kajian_items" rows="7"><?= e(psb_val($s, 'psb_kajian_items')) ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Judul ekstrakurikuler</label>
                    <input class="form-control" name="psb_ekstra_title" value="<?= e(psb_val($s, 'psb_ekstra_title')) ?>">
                    <label class="form-label mt-2">Isi ekstrakurikuler</label>
                    <textarea class="form-control" name="psb_ekstra_items" rows="7"><?= e(psb_val($s, 'psb_ekstra_items')) ?></textarea>
                </div>
            </div>

            <h6 class="mt-4">Sarana pendukung pendidikan</h6>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Label</label><input class="form-control" name="psb_sarana_kicker" value="<?= e(psb_val($s, 'psb_sarana_kicker')) ?>"></div>
                <div class="col-md-8"><label class="form-label">Judul</label><input class="form-control" name="psb_sarana_title" value="<?= e(psb_val($s, 'psb_sarana_title')) ?>"></div>
                <div class="col-12"><label class="form-label">Daftar sarana</label><textarea class="form-control" name="psb_sarana_items" rows="7"><?= e(psb_val($s, 'psb_sarana_items')) ?></textarea></div>
            </div>

            <h6 class="mt-4">Galeri (teks)</h6>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Label</label><input class="form-control" name="psb_galeri_kicker" value="<?= e(psb_val($s, 'psb_galeri_kicker')) ?>"></div>
                <div class="col-md-8"><label class="form-label">Judul</label><input class="form-control" name="psb_galeri_title" value="<?= e(psb_val($s, 'psb_galeri_title')) ?>"></div>
                <div class="col-md-6"><label class="form-label">Teks pengantar</label><textarea class="form-control" name="psb_galeri_lead" rows="2"><?= e(psb_val($s, 'psb_galeri_lead')) ?></textarea></div>
                <div class="col-md-6"><label class="form-label">Teks jika belum ada foto</label><textarea class="form-control" name="psb_galeri_empty" rows="2"><?= e(psb_val($s, 'psb_galeri_empty')) ?></textarea></div>
            </div>

            <h6 class="mt-4">Visi &amp; misi</h6>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Label</label><input class="form-control" name="psb_visi_kicker" value="<?= e(psb_val($s, 'psb_visi_kicker')) ?>"></div>
                <div class="col-md-8"><label class="form-label">Judul</label><input class="form-control" name="psb_visi_title" value="<?= e(psb_val($s, 'psb_visi_title')) ?>"></div>
                <div class="col-md-6"><label class="form-label">Visi</label><textarea class="form-control" name="visi_text" rows="4"><?= e($visiEdit) ?></textarea></div>
                <div class="col-md-6"><label class="form-label">Misi</label><textarea class="form-control" name="misi_text" rows="4"><?= e($misiEdit) ?></textarea></div>
            </div>

            <h6 class="mt-4">Kontak</h6>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Label</label><input class="form-control" name="psb_kontak_kicker" value="<?= e(psb_val($s, 'psb_kontak_kicker')) ?>"></div>
                <div class="col-md-8"><label class="form-label">Judul</label><input class="form-control" name="psb_kontak_title" value="<?= e(psb_val($s, 'psb_kontak_title')) ?>"></div>
                <div class="col-12"><label class="form-label">Alamat</label><textarea class="form-control" name="footer_address" rows="2"><?= e($s['footer_address'] ?? '') ?></textarea></div>
                <div class="col-md-4"><label class="form-label">Telepon</label><input class="form-control" name="footer_phone" value="<?= e($s['footer_phone'] ?? '') ?>"></div>
                <div class="col-md-4"><label class="form-label">Email</label><input class="form-control" name="footer_email" value="<?= e($s['footer_email'] ?? '') ?>"></div>
                <div class="col-md-4"><label class="form-label">WhatsApp URL</label><input class="form-control" name="footer_whatsapp" value="<?= e($s['footer_whatsapp'] ?? '') ?>"></div>
                <div class="col-md-4"><label class="form-label">Facebook</label><input class="form-control" name="footer_facebook" value="<?= e($s['footer_facebook'] ?? '') ?>"></div>
                <div class="col-md-4"><label class="form-label">Instagram</label><input class="form-control" name="footer_instagram" value="<?= e($s['footer_instagram'] ?? '') ?>"></div>
                <div class="col-md-4"><label class="form-label">YouTube</label><input class="form-control" name="footer_youtube" value="<?= e($s['footer_youtube'] ?? '') ?>"></div>
                <div class="col-12"><label class="form-label">Teks footer</label><input class="form-control" name="psb_footer_text" value="<?= e(psb_val($s, 'psb_footer_text')) ?>"></div>
            </div>
            <button class="btn btn-success mt-3" type="submit" name="simpan_isi" value="1">Simpan isi halaman</button>
        </form>
    </div>
</div>

<div class="card card-admin mb-4" id="galeri">
    <div class="card-body">
        <h6>Galeri foto halaman penerimaan</h6>
        <p class="text-muted small mb-3">Foto di sini tampil di bagian Galeri. Bisa juga dikelola di <a href="gallery.php?type=penerimaan">Galeri Foto → Penerimaan</a>.</p>
        <form method="post" enctype="multipart/form-data" class="mb-4">
            <?php csrf_field(); ?>
            <div class="row g-3 align-items-end">
                <div class="col-md-4"><label class="form-label">Judul foto</label><input class="form-control" name="title" required></div>
                <div class="col-md-4"><label class="form-label">Unggah foto</label><input type="file" class="form-control" name="image_file" accept="image/*"></div>
                <div class="col-md-3"><label class="form-label">Atau URL gambar</label><input type="url" class="form-control" name="image_url" placeholder="https://..."></div>
                <div class="col-md-1"><label class="form-label">Urutan</label><input type="number" class="form-control" name="sort_order" value="0"></div>
            </div>
            <button class="btn btn-success btn-sm mt-3" type="submit" name="simpan_galeri" value="1">Tambah foto</button>
        </form>
        <div class="row g-2">
            <?php if ($fotoPenerimaan === []): ?>
            <p class="text-muted mb-0">Belum ada foto.</p>
            <?php endif; ?>
            <?php foreach ($fotoPenerimaan as $item): ?>
            <div class="col-md-3">
                <div class="card card-admin">
                    <img src="<?= e(asset_url($item['image_path'])) ?>" class="card-img-top" style="height:110px;object-fit:cover" alt="">
                    <div class="card-body py-2">
                        <small class="fw-bold d-block"><?= e($item['title']) ?></small>
                        <a class="btn btn-sm btn-outline-primary mt-1" href="gallery.php?type=penerimaan&edit=<?= (int) $item['id'] ?>">Edit</a>
                        <a class="btn btn-sm btn-outline-danger mt-1" href="?hapus_foto=<?= (int) $item['id'] ?>&token=<?= e(csrf_token()) ?>" onclick="return confirm('Hapus foto ini?')">Hapus</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="card card-admin mb-4">
    <div class="card-body">
        <h6>Informasi biaya</h6>
        <form method="post">
            <?php csrf_field(); ?>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Muadalah</label><input class="form-control" name="biaya_muadalah" value="<?= e($s['biaya_muadalah'] ?? 'Rp 150.000') ?>"></div>
                <div class="col-md-4"><label class="form-label">Wustho</label><input class="form-control" name="biaya_wustho" value="<?= e($s['biaya_wustho'] ?? 'Rp 150.000') ?>"></div>
                <div class="col-md-4"><label class="form-label">Ulya</label><input class="form-control" name="biaya_ulya" value="<?= e($s['biaya_ulya'] ?? 'Rp 150.000') ?>"></div>
                <div class="col-12"><label class="form-label">Rekening / cara bayar</label><textarea class="form-control" name="biaya_rekening" rows="2"><?= e($s['biaya_rekening'] ?? '') ?></textarea></div>
                <div class="col-12"><label class="form-label">Catatan</label><textarea class="form-control" name="biaya_catatan" rows="2"><?= e($s['biaya_catatan'] ?? '') ?></textarea></div>
            </div>
            <button class="btn btn-success mt-3" type="submit" name="simpan_biaya" value="1">Simpan biaya</button>
        </form>
    </div>
</div>
<div class="card card-admin">
    <div class="card-body p-0">
        <div class="p-3"><h6 class="mb-0">Data formulir masuk</h6></div>
        <table class="table table-hover mb-0">
            <thead><tr><th>Waktu</th><th>Wali</th><th>WA</th><th>Santri</th><th>Jenjang</th><th></th></tr></thead>
            <tbody>
            <?php if ($daftar === []): ?>
            <tr><td colspan="6" class="text-muted p-3">Belum ada data.</td></tr>
            <?php endif; ?>
            <?php foreach ($daftar as $row): ?>
            <tr>
                <td><?= e((string) $row['created_at']) ?></td>
                <td><?= e((string) $row['nama_wali']) ?></td>
                <td><?= e((string) $row['no_wa']) ?></td>
                <td><?= e((string) $row['nama_santri']) ?><?php if (!empty($row['catatan'])): ?><br><small class="text-muted"><?= e((string) $row['catatan']) ?></small><?php endif; ?></td>
                <td><?= e((string) $row['jenjang']) ?></td>
                <td class="text-end">
                    <a class="btn btn-sm btn-outline-danger" href="?delete=<?= (int) $row['id'] ?>&token=<?= e(csrf_token()) ?>" onclick="return confirm('Hapus data ini?')">Hapus</a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php admin_footer(); ?>
