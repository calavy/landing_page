<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';

content()->ensurePsbTables();
content()->ensureGalleryTypes();
$s = content()->getSettings();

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
            $oldBanner = $s['psb_hero_bg_image'] ?? '';
            if (isset($_POST['hapus_banner'])) {
                $banner = '';
            } else {
                $banner = handle_upload('psb_banner_file', 'images', $oldBanner !== '' ? $oldBanner : null);
                if (!empty($_POST['psb_banner_url'])) {
                    $banner = trim((string) $_POST['psb_banner_url']);
                }
            }
            $bgMode = (string) ($_POST['psb_hero_bg_mode'] ?? 'solid');
            if (!in_array($bgMode, ['solid', 'gradient', 'photo'], true)) {
                $bgMode = 'solid';
            }
            if ($bgMode === 'photo' && trim((string) $banner) === '') {
                $bgMode = 'solid';
            }
            $navy = strtolower(trim((string) ($_POST['psb_color_navy'] ?? '')));
            $gold = strtolower(trim((string) ($_POST['psb_color_gold'] ?? '')));
            $cream = strtolower(trim((string) ($_POST['psb_color_cream'] ?? '')));
            $gradFrom = strtolower(trim((string) ($_POST['psb_color_grad_from'] ?? '')));
            $gradTo = strtolower(trim((string) ($_POST['psb_color_grad_to'] ?? '')));
            $heroX = max(0, min(100, (int) ($_POST['psb_hero_x'] ?? 50)));
            $heroY = max(0, min(100, (int) ($_POST['psb_hero_y'] ?? 100)));
            content()->saveSettings([
                'psb_hero_image' => (string) ($bg ?? $oldImg),
                'psb_hero_height' => (string) max(240, min(640, (int) ($_POST['psb_hero_height'] ?? 420))),
                'psb_hero_scale' => (string) max(70, min(140, (int) ($_POST['psb_hero_scale'] ?? 100))),
                'psb_hero_x' => (string) $heroX,
                'psb_hero_y' => (string) $heroY,
                'psb_hero_position' => $heroY <= 33 ? 'top' : ($heroY >= 67 ? 'bottom' : 'center'),
                'psb_hero_align' => $heroX <= 33 ? 'left' : ($heroX >= 67 ? 'right' : 'center'),
                'psb_hero_kicker' => trim((string) ($_POST['psb_hero_kicker'] ?? '')),
                'psb_hero_title' => trim((string) ($_POST['psb_hero_title'] ?? '')),
                'psb_hero_lead' => trim((string) ($_POST['psb_hero_lead'] ?? '')),
                'psb_header_tag' => trim((string) ($_POST['psb_header_tag'] ?? '')),
                'psb_color_navy' => preg_match('/^#[0-9a-f]{6}$/', $navy) ? $navy : psb_hex_color($s, 'psb_color_navy'),
                'psb_color_gold' => preg_match('/^#[0-9a-f]{6}$/', $gold) ? $gold : psb_hex_color($s, 'psb_color_gold'),
                'psb_color_cream' => preg_match('/^#[0-9a-f]{6}$/', $cream) ? $cream : psb_hex_color($s, 'psb_color_cream'),
                'psb_hero_bg_mode' => $bgMode,
                'psb_hero_bg_image' => (string) ($banner ?? $oldBanner),
                'psb_hero_overlay' => (string) max(0, min(80, (int) ($_POST['psb_hero_overlay'] ?? 45))),
                'psb_color_grad_from' => preg_match('/^#[0-9a-f]{6}$/', $gradFrom) ? $gradFrom : psb_hex_color($s, 'psb_color_grad_from'),
                'psb_color_grad_to' => preg_match('/^#[0-9a-f]{6}$/', $gradTo) ? $gradTo : psb_hex_color($s, 'psb_color_grad_to'),
                'psb_grad_angle' => (string) max(0, min(360, (int) ($_POST['psb_grad_angle'] ?? 160))),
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
$fotoPenerimaan = content()->allGallery('penerimaan');
$heroPreview = asset_url($s['psb_hero_image'] ?? '');
$bannerPreview = asset_url($s['psb_hero_bg_image'] ?? '');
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
                    <label class="form-label">URL foto santri</label>
                    <input type="url" class="form-control" name="psb_hero_url" placeholder="https://..." value="<?= preg_match('#^https?://#', $s['psb_hero_image'] ?? '') ? e((string) $s['psb_hero_image']) : '' ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Atau unggah foto</label>
                    <input type="file" class="form-control" name="psb_hero_file" accept="image/png,image/webp,image/jpeg,image/gif">
                    <div class="form-text">PNG transparan tampil tanpa kotak latar.</div>
                </div>
                <?php if ($heroPreview): ?>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="hapus_latar" value="1" id="hapus_latar">
                        <label class="form-check-label" for="hapus_latar">Hapus foto santri</label>
                    </div>
                </div>
                <?php endif; ?>
                <div class="col-md-3">
                    <label class="form-label">Tinggi foto (px)</label>
                    <input type="number" class="form-control" name="psb_hero_height" min="240" max="640" value="<?= e((string) psb_hero_height($s)) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Ukuran foto (%)</label>
                    <input type="number" class="form-control" name="psb_hero_scale" min="70" max="140" value="<?= e((string) psb_hero_scale($s)) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Posisi horizontal (%)</label>
                    <input type="range" class="form-range" name="psb_hero_x" min="0" max="100" value="<?= e((string) psb_hero_axis($s, 'x')) ?>" id="psbHeroX">
                    <div class="form-text"><span id="psbHeroXVal"><?= e((string) psb_hero_axis($s, 'x')) ?></span>% · kiri ke kanan</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Posisi vertikal (%)</label>
                    <input type="range" class="form-range" name="psb_hero_y" min="0" max="100" value="<?= e((string) psb_hero_axis($s, 'y')) ?>" id="psbHeroY">
                    <div class="form-text"><span id="psbHeroYVal"><?= e((string) psb_hero_axis($s, 'y')) ?></span>% · atas ke bawah</div>
                    <button type="button" class="btn btn-outline-secondary btn-sm mt-1" id="psbHeroStickBottom">Pepet ke bawah</button>
                </div>
                <div class="col-12">
                    <label class="form-label">Preview posisi foto</label>
                    <div class="psb-admin-preview" id="psbAdminPreview" data-banner-src="<?= e($bannerPreview) ?>">
                        <div class="psb-admin-preview-copy">
                            <small>Penerimaan Santri Baru</small>
                            <strong>Informasi pendaftaran</strong>
                            <span>Geser foto di preview untuk mengubah posisi.</span>
                        </div>
                        <div class="psb-admin-preview-stage" id="psbPreviewStage">
                            <?php if ($heroPreview): ?>
                            <img src="<?= e($heroPreview) ?>" alt="Preview foto santri" id="psbPreviewImg" draggable="false">
                            <?php else: ?>
                            <div class="psb-admin-preview-empty">Belum ada foto</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="form-text">Preview mengikuti tinggi, ukuran, posisi, dan warna. Simpan agar tampil di halaman.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Warna utama</label>
                    <input type="color" class="form-control form-control-color" name="psb_color_navy" value="<?= e(psb_hex_color($s, 'psb_color_navy')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Warna aksen</label>
                    <input type="color" class="form-control form-control-color" name="psb_color_gold" value="<?= e(psb_hex_color($s, 'psb_color_gold')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Warna latar halaman</label>
                    <input type="color" class="form-control form-control-color" name="psb_color_cream" value="<?= e(psb_hex_color($s, 'psb_color_cream')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Latar hero</label>
                    <?php $bgMode = psb_hero_bg_mode($s); ?>
                    <select class="form-select" name="psb_hero_bg_mode" id="psbHeroBgMode">
                        <option value="solid" <?= $bgMode === 'solid' ? 'selected' : '' ?>>Warna polos</option>
                        <option value="gradient" <?= $bgMode === 'gradient' ? 'selected' : '' ?>>Gradient</option>
                        <option value="photo" <?= $bgMode === 'photo' ? 'selected' : '' ?>>Foto</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label">URL foto latar banner</label>
                    <input type="url" class="form-control" name="psb_banner_url" placeholder="https://..." value="<?= preg_match('#^https?://#', $s['psb_hero_bg_image'] ?? '') ? e((string) $s['psb_hero_bg_image']) : '' ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Atau unggah foto latar</label>
                    <input type="file" class="form-control" name="psb_banner_file" id="psbBannerFile" accept="image/png,image/webp,image/jpeg,image/gif">
                    <div class="form-text">Foto ini menjadi background banner.</div>
                </div>
                <?php if ($bannerPreview): ?>
                <div class="col-md-6">
                    <img src="<?= e($bannerPreview) ?>" alt="Preview latar banner" class="psb-admin-banner-thumb" id="psbBannerThumb">
                </div>
                <div class="col-md-6">
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="hapus_banner" value="1" id="hapus_banner">
                        <label class="form-check-label" for="hapus_banner">Hapus foto latar banner</label>
                    </div>
                </div>
                <?php else: ?>
                <img src="" alt="" class="psb-admin-banner-thumb d-none" id="psbBannerThumb">
                <?php endif; ?>
                <div class="col-md-6">
                    <label class="form-label">Gelap overlay foto (%)</label>
                    <input type="range" class="form-range" name="psb_hero_overlay" min="0" max="80" value="<?= e((string) psb_hero_overlay($s)) ?>" id="psbHeroOverlay">
                    <div class="form-text"><span id="psbHeroOverlayVal"><?= e((string) psb_hero_overlay($s)) ?></span>% · agar teks tetap terbaca</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Warna gradient awal</label>
                    <input type="color" class="form-control form-control-color" name="psb_color_grad_from" value="<?= e(psb_hex_color($s, 'psb_color_grad_from')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Warna gradient akhir</label>
                    <input type="color" class="form-control form-control-color" name="psb_color_grad_to" value="<?= e(psb_hex_color($s, 'psb_color_grad_to')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Arah gradient (°)</label>
                    <input type="range" class="form-range" name="psb_grad_angle" min="0" max="360" value="<?= e((string) psb_grad_angle($s)) ?>" id="psbGradAngle">
                    <div class="form-text"><span id="psbGradAngleVal"><?= e((string) psb_grad_angle($s)) ?></span>°</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Preview gradient</label>
                    <div class="psb-admin-grad-preview" id="psbGradPreview"></div>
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
    <div class="card-body">
        <h6 class="mb-2">Data santri yang sudah daftar</h6>
        <p class="text-muted small mb-3">Lihat daftar pendaftar, umur, alamat, nama orang tua, dan pengaturan WhatsApp Fonnte.</p>
        <a class="btn btn-outline-primary" href="psb-pendaftar.php">Buka Data Santri PSB</a>
    </div>
</div>
<script>
(function () {
    var form = document.querySelector('form[enctype="multipart/form-data"]');
    var preview = document.getElementById('psbAdminPreview');
    var stage = document.getElementById('psbPreviewStage');
    var img = document.getElementById('psbPreviewImg');
    var xInput = document.getElementById('psbHeroX');
    var yInput = document.getElementById('psbHeroY');
    var xVal = document.getElementById('psbHeroXVal');
    var yVal = document.getElementById('psbHeroYVal');
    var mode = document.getElementById('psbHeroBgMode');
    var angle = document.getElementById('psbGradAngle');
    var angleVal = document.getElementById('psbGradAngleVal');
    var gradPreview = document.getElementById('psbGradPreview');
    var overlay = document.getElementById('psbHeroOverlay');
    var overlayVal = document.getElementById('psbHeroOverlayVal');
    var bannerFile = document.getElementById('psbBannerFile');
    var bannerThumb = document.getElementById('psbBannerThumb');
    var bannerSrc = preview.getAttribute('data-banner-src') || '';
    if (!form || !preview || !xInput || !yInput) return;

    function val(name) {
        var el = form.querySelector('[name="' + name + '"]');
        return el ? el.value : '';
    }
    function heroBg() {
        if (mode && mode.value === 'photo' && bannerSrc) {
            var alpha = ((overlay ? parseInt(overlay.value, 10) : 45) / 100).toFixed(2);
            return 'linear-gradient(rgba(8, 18, 36, ' + alpha + '), rgba(8, 18, 36, ' + alpha + ')), url("' + bannerSrc.replace(/"/g, '\\"') + '")';
        }
        if (mode && mode.value === 'gradient') {
            return 'linear-gradient(' + (angle ? angle.value : '160') + 'deg, ' + val('psb_color_grad_from') + ', ' + val('psb_color_grad_to') + ')';
        }
        return val('psb_color_navy');
    }
    function displayHeight() {
        var h = parseInt(val('psb_hero_height') || '420', 10);
        var s = parseInt(val('psb_hero_scale') || '100', 10);
        if (isNaN(h)) h = 420;
        if (isNaN(s)) s = 100;
        return Math.max(240, Math.min(640, Math.round(h * s / 100)));
    }
    function syncPreview() {
        var bg = heroBg();
        preview.style.background = bg;
        preview.style.backgroundSize = (mode && mode.value === 'photo' && bannerSrc) ? 'cover' : 'auto';
        preview.style.backgroundPosition = 'center';
        if (gradPreview) gradPreview.style.background = 'linear-gradient(' + (angle ? angle.value : '160') + 'deg, ' + val('psb_color_grad_from') + ', ' + val('psb_color_grad_to') + ')';
        if (overlayVal && overlay) overlayVal.textContent = overlay.value;
        preview.style.height = Math.max(240, Math.round(displayHeight() * 0.62)) + 'px';
        if (img) {
            img.style.left = xInput.value + '%';
            img.style.top = yInput.value + '%';
            img.style.transform = 'translate(-' + xInput.value + '%, -' + yInput.value + '%)';
        }
        if (xVal) xVal.textContent = xInput.value;
        if (yVal) yVal.textContent = yInput.value;
        if (angleVal && angle) angleVal.textContent = angle.value;
    }
    function setFromPointer(ev) {
        if (!stage) return;
        var rect = stage.getBoundingClientRect();
        var x = Math.round(((ev.clientX - rect.left) / rect.width) * 100);
        var y = Math.round(((ev.clientY - rect.top) / rect.height) * 100);
        xInput.value = String(Math.max(0, Math.min(100, x)));
        yInput.value = String(Math.max(0, Math.min(100, y)));
        syncPreview();
    }
    form.addEventListener('input', syncPreview);
    form.addEventListener('change', syncPreview);
    if (bannerFile) {
        bannerFile.addEventListener('change', function () {
            var file = bannerFile.files && bannerFile.files[0];
            if (!file) return;
            bannerSrc = URL.createObjectURL(file);
            if (bannerThumb) {
                bannerThumb.src = bannerSrc;
                bannerThumb.classList.remove('d-none');
            }
            if (mode) mode.value = 'photo';
            syncPreview();
        });
    }
    var bannerUrl = form.querySelector('[name="psb_banner_url"]');
    if (bannerUrl) {
        bannerUrl.addEventListener('input', function () {
            if (bannerUrl.value) {
                bannerSrc = bannerUrl.value;
                if (mode) mode.value = 'photo';
            }
            syncPreview();
        });
    }
    var stickBottom = document.getElementById('psbHeroStickBottom');
    if (stickBottom) {
        stickBottom.addEventListener('click', function () {
            yInput.value = '100';
            syncPreview();
        });
    }
    if (stage) {
        var dragging = false;
        stage.addEventListener('pointerdown', function (ev) {
            dragging = true;
            stage.setPointerCapture(ev.pointerId);
            setFromPointer(ev);
        });
        stage.addEventListener('pointermove', function (ev) {
            if (dragging) setFromPointer(ev);
        });
        stage.addEventListener('pointerup', function () { dragging = false; });
        stage.addEventListener('pointercancel', function () { dragging = false; });
    }
    syncPreview();
})();
</script>
<?php admin_footer(); ?>
