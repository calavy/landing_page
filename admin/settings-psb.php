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

if (isset($_GET['hapus_drive_json']) && verify_csrf($_GET['token'] ?? '')) {
    psb_drive_delete_credentials();
    content()->saveSettings(['psb_drive_enabled' => '0']);
    flash('success', 'File kunci Google Drive dihapus. Unggah Drive dimatikan.');
    redirect('settings-psb.php#drive');
}

if (isset($_GET['putus_drive_oauth']) && verify_csrf($_GET['token'] ?? '')) {
    psb_drive_oauth_disconnect();
    content()->saveSettings(['psb_drive_enabled' => '0']);
    flash('success', 'Hubungan akun Google Drive diputus.');
    redirect('settings-psb.php#drive');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    if (isset($_POST['unggah_latar']) || isset($_POST['hapus_latar_slide']) || isset($_POST['naik_latar']) || isset($_POST['turun_latar'])) {
        try {
            $slides = psb_hero_slides($s);
            if (isset($_POST['unggah_latar'])) {
                $files = $_FILES['hero_bg_files'] ?? null;
                if (!is_array($files) || !isset($files['name']) || !is_array($files['name'])) {
                    throw new RuntimeException('Pilih minimal satu foto latar.');
                }
                $added = 0;
                foreach ($files['name'] as $i => $name) {
                    if ((int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    $slides[] = ['path' => psb_hero_store_upload([
                        'name' => $name,
                        'type' => $files['type'][$i] ?? '',
                        'tmp_name' => $files['tmp_name'][$i] ?? '',
                        'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                        'size' => $files['size'][$i] ?? 0,
                    ])];
                    $added++;
                }
                if ($added === 0) {
                    throw new RuntimeException('Pilih minimal satu foto latar.');
                }
                content()->saveSettings([
                    'psb_hero_slides' => (string) json_encode(array_values($slides), JSON_UNESCAPED_UNICODE),
                ]);
                flash('success', $added . ' foto latar ditambahkan.');
                redirect('settings-psb.php#tampilan');
            }

            $index = (int) ($_POST['slide_index'] ?? -1);
            if (isset($_POST['hapus_latar_slide'])) {
                if (!isset($slides[$index])) {
                    throw new RuntimeException('Foto latar tidak ditemukan.');
                }
                $path = (string) $slides[$index]['path'];
                array_splice($slides, $index, 1);
                content()->saveSettings([
                    'psb_hero_slides' => (string) json_encode(array_values($slides), JSON_UNESCAPED_UNICODE),
                ]);
                if (psb_hero_slide_is_upload($path)) {
                    delete_upload($path);
                }
                flash('success', 'Foto latar dihapus.');
                redirect('settings-psb.php#tampilan');
            }

            $swap = isset($_POST['naik_latar']) ? $index - 1 : $index + 1;
            if (!isset($slides[$index], $slides[$swap])) {
                throw new RuntimeException('Urutan foto tidak dapat diubah.');
            }
            $tmp = $slides[$index];
            $slides[$index] = $slides[$swap];
            $slides[$swap] = $tmp;
            content()->saveSettings([
                'psb_hero_slides' => (string) json_encode(array_values($slides), JSON_UNESCAPED_UNICODE),
            ]);
            flash('success', 'Urutan foto latar disimpan.');
            redirect('settings-psb.php#tampilan');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
            redirect('settings-psb.php#tampilan');
        }
    }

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
            $oldPutri = $s['psb_hero_image_putri'] ?? '';
            if (isset($_POST['hapus_putri'])) {
                $putri = '';
            } else {
                $putri = handle_upload('psb_hero_putri_file', 'images', $oldPutri !== '' ? $oldPutri : null);
                if (!empty($_POST['psb_hero_putri_url'])) {
                    $putri = trim((string) $_POST['psb_hero_putri_url']);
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
            $heroVhRaw = trim((string) ($_POST['psb_hero_vh'] ?? ''));
            $heroIntervalRaw = trim((string) ($_POST['psb_hero_interval'] ?? ''));
            $heroSantriRaw = trim((string) ($_POST['psb_hero_santri_pct'] ?? ''));
            $heroFocus = (string) ($_POST['psb_hero_focus'] ?? '');
            if (!preg_match('/^\d+$/', $heroVhRaw) || (int) $heroVhRaw < 55 || (int) $heroVhRaw > 90) {
                throw new RuntimeException('Tinggi latar hero harus 55 sampai 90 vh.');
            }
            if (!preg_match('/^\d+$/', $heroIntervalRaw) || (int) $heroIntervalRaw < 4 || (int) $heroIntervalRaw > 10) {
                throw new RuntimeException('Jeda pergantian harus 4 sampai 10 detik.');
            }
            if (!preg_match('/^\d+$/', $heroSantriRaw) || (int) $heroSantriRaw < 50 || (int) $heroSantriRaw > 85) {
                throw new RuntimeException('Tinggi foto santri harus 50 sampai 85 persen.');
            }
            if (!in_array($heroFocus, ['atas', 'tengah', 'bawah'], true)) {
                throw new RuntimeException('Posisi fokus harus atas, tengah, atau bawah.');
            }
            content()->saveSettings([
                'psb_hero_image' => (string) ($bg ?? $oldImg),
                'psb_hero_image_putri' => (string) ($putri ?? $oldPutri),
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
                'psb_hero_vh' => (string) (int) $heroVhRaw,
                'psb_hero_interval' => (string) (int) $heroIntervalRaw,
                'psb_hero_santri_pct' => (string) (int) $heroSantriRaw,
                'psb_hero_focus' => $heroFocus,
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
            'footer_whatsapp' => (static function (): string {
                $phone = preg_replace('/\D+/', '', (string) ($_POST['footer_phone'] ?? '')) ?? '';
                if ($phone === '') {
                    return '';
                }
                if (str_starts_with($phone, '0')) {
                    $phone = '62' . substr($phone, 1);
                }
                return 'https://wa.me/' . $phone;
            })(),
            'footer_facebook' => trim((string) ($_POST['footer_facebook'] ?? '')),
            'footer_instagram' => trim((string) ($_POST['footer_instagram'] ?? '')),
            'footer_youtube' => trim((string) ($_POST['footer_youtube'] ?? '')),
            'psb_footer_text' => trim((string) ($_POST['psb_footer_text'] ?? '')),
            'map_asrama1_title' => trim((string) ($_POST['map_asrama1_title'] ?? '')),
            'map_asrama1_query' => trim((string) ($_POST['map_asrama1_query'] ?? '')),
            'map_asrama2_title' => trim((string) ($_POST['map_asrama2_title'] ?? '')),
            'map_asrama2_query' => trim((string) ($_POST['map_asrama2_query'] ?? '')),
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
        $groups = psb_biaya_groups_from_post($_POST);
        $legacy = [
            'biaya_muadalah' => trim((string) ($s['biaya_muadalah'] ?? '')),
            'biaya_wustho' => trim((string) ($s['biaya_wustho'] ?? '')),
            'biaya_ulya' => trim((string) ($s['biaya_ulya'] ?? '')),
        ];
        foreach ($groups as $group) {
            foreach ($group['items'] as $item) {
                $key = strtolower($item['name']);
                if ($key === 'muadalah') {
                    $legacy['biaya_muadalah'] = $item['detail'];
                } elseif ($key === 'wustho') {
                    $legacy['biaya_wustho'] = $item['detail'];
                } elseif ($key === 'ulya') {
                    $legacy['biaya_ulya'] = $item['detail'];
                }
            }
        }
        content()->saveSettings($legacy + [
            'psb_biaya_groups' => psb_biaya_groups_json($groups),
            'biaya_rekening' => trim($_POST['biaya_rekening'] ?? ''),
            'biaya_catatan' => trim($_POST['biaya_catatan'] ?? ''),
        ]);
        flash('success', 'Informasi biaya disimpan.');
        redirect('settings-psb.php#biaya');
    }

    if (isset($_POST['simpan_formulir'])) {
        content()->saveSettings([
            'psb_formulir_fields' => psb_formulir_fields_json(psb_formulir_fields_from_post($_POST)),
            'psb_formulir_docs' => psb_formulir_docs_json(psb_formulir_docs_from_post($_POST)),
        ]);
        flash('success', 'Pengaturan formulir dan dokumen disimpan.');
        redirect('settings-psb.php#formulir');
    }

    if (isset($_POST['simpan_drive']) || isset($_POST['tes_drive'])) {
        try {
            psb_drive_save_credentials_upload('psb_drive_json');
            $clientId = trim((string) ($_POST['psb_drive_client_id'] ?? ''));
            $clientSecret = trim((string) ($_POST['psb_drive_client_secret'] ?? ''));
            if ($clientId !== '' || $clientSecret !== '') {
                $oldClient = psb_drive_oauth_client();
                if ($clientSecret === '' && $oldClient !== null) {
                    $clientSecret = $oldClient['client_secret'];
                }
                psb_drive_oauth_save_client($clientId !== '' ? $clientId : (string) ($oldClient['client_id'] ?? ''), $clientSecret);
            }
            $folderId = psb_drive_folder_id_normalize((string) ($_POST['psb_drive_folder_id'] ?? ''));
            $enabled = isset($_POST['psb_drive_enabled']) ? '1' : '0';
            if ($enabled === '1' && ($folderId === '' || !psb_drive_oauth_connected())) {
                throw new RuntimeException('Untuk mengaktifkan Drive, isi Folder ID lalu hubungkan akun Google pemilik folder.');
            }
            content()->saveSettings([
                'psb_drive_enabled' => $enabled,
                'psb_drive_folder_id' => $folderId,
                'psb_drive_keep_local' => isset($_POST['psb_drive_keep_local']) ? '1' : '0',
            ]);
            if (isset($_POST['tes_drive'])) {
                $fresh = content()->getSettings();
                $result = psb_drive_test_connection($fresh);
                flash('success', $result['message']);
            } else {
                flash('success', 'Pengaturan Google Drive disimpan.');
            }
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('settings-psb.php#drive');
    }
}

$s = content()->getSettings();
$fotoPenerimaan = content()->allGallery('penerimaan');
$biayaGroups = psb_biaya_groups($s);
$formulirFields = psb_formulir_fields($s);
$formulirDocs = psb_formulir_docs($s);
$driveEmail = psb_drive_client_email();
$driveReady = psb_drive_enabled($s);
$driveFolderId = psb_drive_folder_id_normalize((string) ($s['psb_drive_folder_id'] ?? ''));
$driveOauthClient = psb_drive_oauth_client();
$driveOauthEmail = psb_drive_oauth_email();
$driveOauthConnected = psb_drive_oauth_connected();
$driveRedirectUri = psb_drive_oauth_redirect_uri();
$heroPreview = asset_url($s['psb_hero_image'] ?? '');
$putriCustom = trim((string) ($s['psb_hero_image_putri'] ?? ''));
$putriPreview = $putriCustom !== '' ? asset_url($putriCustom) : asset_url('assets/santri-putri.png');
$bannerPreview = asset_url($s['psb_hero_bg_image'] ?? '');
$heroSlides = psb_hero_slides($s);
$heroSlidePreview = [];
foreach ($heroSlides as $slide) {
    $src = psb_hero_slide_url((string) $slide['path']);
    if ($src !== '') {
        $heroSlidePreview[] = $src;
    }
}
$heroBgPreview = $heroSlidePreview[0] ?? '';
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
    Setiap bagian bisa diciutkan. Klik judul untuk membuka bagian yang ingin diedit.
</p>
<div class="psb-admin-section-toolbar">
    <button type="button" class="btn btn-outline-secondary btn-sm" data-psb-sections="open">Buka semua</button>
    <button type="button" class="btn btn-outline-secondary btn-sm" data-psb-sections="close">Ciutkan semua</button>
</div>

<div class="card card-admin mb-4 psb-admin-section" id="tampilan">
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
                    <label class="form-label">URL foto santri putra</label>
                    <input type="url" class="form-control" name="psb_hero_url" placeholder="https://..." value="<?= preg_match('#^https?://#', $s['psb_hero_image'] ?? '') ? e((string) $s['psb_hero_image']) : '' ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Atau unggah foto putra</label>
                    <input type="file" class="form-control" name="psb_hero_file" accept="image/png,image/webp,image/jpeg">
                    <div class="form-text">PNG transparan tampil tanpa kotak latar.</div>
                </div>
                <?php if ($heroPreview): ?>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="hapus_latar" value="1" id="hapus_latar">
                        <label class="form-check-label" for="hapus_latar">Hapus foto santri putra</label>
                    </div>
                </div>
                <?php endif; ?>
                <div class="col-md-8">
                    <label class="form-label">URL foto santri putri</label>
                    <input type="url" class="form-control" name="psb_hero_putri_url" id="psbPutriUrl" placeholder="https://..." value="<?= preg_match('#^https?://#', $putriCustom) ? e($putriCustom) : '' ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Atau unggah foto putri</label>
                    <input type="file" class="form-control" name="psb_hero_putri_file" id="psbPutriFile" accept="image/png,image/webp,image/jpeg">
                    <div class="form-text">PNG transparan tampil tanpa kotak latar. Jika kosong, foto bawaan tetap dipakai.</div>
                </div>
                <?php if ($putriPreview): ?>
                <div class="col-md-4">
                    <img src="<?= e($putriPreview) ?>" alt="Preview foto santri putri" class="psb-admin-putri-thumb" id="psbPutriThumb">
                </div>
                <?php else: ?>
                <img src="" alt="" class="psb-admin-putri-thumb d-none" id="psbPutriThumb">
                <?php endif; ?>
                <?php if ($putriCustom !== ''): ?>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="hapus_putri" value="1" id="hapus_putri">
                        <label class="form-check-label" for="hapus_putri">Hapus foto santri putri</label>
                    </div>
                </div>
                <?php endif; ?>
                <div class="col-md-3">
                    <label class="form-label">Tinggi foto santri (px)</label>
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
                <div class="col-md-6">
                    <label class="form-label" for="psbHeroVh">Tinggi latar hero</label>
                    <input type="range" class="form-range" name="psb_hero_vh" id="psbHeroVh" min="55" max="90" step="1" value="<?= e((string) psb_hero_vh($s)) ?>">
                    <div class="form-text"><span id="psbHeroVhVal"><?= e((string) psb_hero_vh($s)) ?></span>vh · isi 55 sampai 90. Nilai ini mengisi --tinggi-hero.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="psbHeroSantriPct">Tinggi foto santri (%)</label>
                    <input type="range" class="form-range" name="psb_hero_santri_pct" id="psbHeroSantriPct" min="50" max="85" step="1" value="<?= e((string) psb_hero_santri_pct($s)) ?>">
                    <div class="form-text"><span id="psbHeroSantriPctVal"><?= e((string) psb_hero_santri_pct($s)) ?></span>% dari tinggi hero.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="psbHeroInterval">Jeda pergantian foto (detik)</label>
                    <input type="number" class="form-control" name="psb_hero_interval" id="psbHeroInterval" min="4" max="10" step="1" value="<?= e((string) psb_hero_interval($s)) ?>" required>
                    <div class="form-text">Isi 4 sampai 10.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="psbHeroFocus">Posisi fokus foto latar</label>
                    <select class="form-select" name="psb_hero_focus" id="psbHeroFocus">
                        <?php foreach (['atas' => 'Atas', 'tengah' => 'Tengah', 'bawah' => 'Bawah'] as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?= psb_hero_focus($s) === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Preview hero</label>
                    <div class="psb-admin-preview" id="psbAdminPreview" data-banner-src="<?= e($heroBgPreview) ?>" data-hero-slides="<?= e((string) json_encode($heroSlidePreview, JSON_UNESCAPED_SLASHES)) ?>">
                        <div class="psb-admin-preview-bg" id="psbPreviewBg" aria-hidden="true"></div>
                        <div class="psb-admin-preview-shade" aria-hidden="true"></div>
                        <div class="psb-admin-preview-copy">
                            <small id="psbPreviewKicker"><?= e(psb_val($s, 'psb_hero_kicker')) ?></small>
                            <strong id="psbPreviewTitle"><?= e(psb_val($s, 'psb_hero_title')) ?></strong>
                            <span id="psbPreviewLead"><?= e(psb_val($s, 'psb_hero_lead')) ?></span>
                        </div>
                        <div class="psb-admin-preview-stage" id="psbPreviewStage">
                            <?php if ($heroPreview): ?>
                            <img src="<?= e($heroPreview) ?>" alt="Preview foto santri" id="psbPreviewImg" draggable="false">
                            <?php else: ?>
                            <div class="psb-admin-preview-empty">Belum ada foto</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="form-text">Preview mengikuti foto latar, tinggi hero, judul, dan posisi foto santri. Simpan agar tampil di halaman.</div>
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
                    <input type="file" class="form-control" name="psb_banner_file" id="psbBannerFile" accept="image/png,image/webp,image/jpeg">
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
        <hr class="my-4">
        <h6>Foto latar hero</h6>
        <p class="text-muted small">Foto pondok berganti sesuai urutan. Unggahan JPG, PNG, atau WEBP, maksimal 2 MB.</p>
        <form method="post" enctype="multipart/form-data" class="mb-3">
            <?php csrf_field(); ?>
            <input class="form-control" type="file" name="hero_bg_files[]" accept="image/jpeg,image/png,image/webp" multiple required>
            <button class="btn btn-success mt-3" type="submit" name="unggah_latar" value="1">Unggah foto latar</button>
        </form>
        <?php if ($heroSlides === []): ?>
        <p class="mb-0">Belum ada foto latar.</p>
        <?php endif; ?>
        <?php foreach ($heroSlides as $i => $slide): ?>
        <div class="d-flex gap-3 align-items-center border rounded p-2 mb-2">
            <img src="<?= e(psb_hero_slide_url((string) $slide['path'])) ?>" alt="" style="width:120px;height:72px;object-fit:cover;border-radius:8px;">
            <div class="flex-grow-1">
                <div class="small text-muted">Urutan <?= (int) $i + 1 ?></div>
                <div class="small"><?= e((string) $slide['path']) ?></div>
            </div>
            <form method="post" class="d-flex gap-1">
                <?php csrf_field(); ?>
                <input type="hidden" name="slide_index" value="<?= (int) $i ?>">
                <button class="btn btn-sm btn-outline-secondary" type="submit" name="naik_latar" value="1"<?= $i === 0 ? ' disabled' : '' ?>>Naik</button>
                <button class="btn btn-sm btn-outline-secondary" type="submit" name="turun_latar" value="1"<?= $i === count($heroSlides) - 1 ? ' disabled' : '' ?>>Turun</button>
                <button class="btn btn-sm btn-outline-danger" type="submit" name="hapus_latar_slide" value="1" onclick="return confirm('Hapus foto latar ini?')">Hapus</button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card card-admin mb-4 psb-admin-section" id="isi">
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
                <div class="col-md-6"><label class="form-label">Judul maps Asrama 1</label><input class="form-control" name="map_asrama1_title" value="<?= e($s['map_asrama1_title'] ?? 'Asrama 1 Randukuning') ?>"></div>
                <div class="col-md-6"><label class="form-label">Koordinat atau link maps Asrama 1</label><input class="form-control" name="map_asrama1_query" value="<?= e(array_key_exists('map_asrama1_query', $s) ? (string) $s['map_asrama1_query'] : maps_default_asrama1_query()) ?>"><div class="form-text">Contoh: -7.551679, 110.300825 atau link Google Maps.</div></div>
                <div class="col-md-6"><label class="form-label">Judul maps Asrama 2</label><input class="form-control" name="map_asrama2_title" value="<?= e($s['map_asrama2_title'] ?? 'Asrama 2 Watusari') ?>"></div>
                <div class="col-md-6"><label class="form-label">Koordinat atau link maps Asrama 2</label><input class="form-control" name="map_asrama2_query" value="<?= e(array_key_exists('map_asrama2_query', $s) ? (string) $s['map_asrama2_query'] : maps_default_asrama2_query()) ?>"><div class="form-text">Contoh: -7.5560336, 110.3003404 atau link Google Maps. Kosongkan untuk menyembunyikan kartu.</div></div>
                <div class="col-md-4"><label class="form-label">Nomor WhatsApp</label><input class="form-control" name="footer_phone" value="<?= e(psb_whatsapp_phone()) ?>"></div>
                <div class="col-md-4"><label class="form-label">Email</label><input class="form-control" name="footer_email" value="<?= e($s['footer_email'] ?? '') ?>"></div>
                <div class="col-md-4"><label class="form-label">Facebook</label><input class="form-control" name="footer_facebook" value="<?= e($s['footer_facebook'] ?? '') ?>"></div>
                <div class="col-md-4"><label class="form-label">Instagram</label><input class="form-control" name="footer_instagram" value="<?= e($s['footer_instagram'] ?? '') ?>"></div>
                <div class="col-md-4"><label class="form-label">YouTube</label><input class="form-control" name="footer_youtube" value="<?= e($s['footer_youtube'] ?? '') ?>"></div>
                <div class="col-12"><label class="form-label">Teks footer</label><input class="form-control" name="psb_footer_text" value="<?= e(psb_val($s, 'psb_footer_text')) ?>"></div>
            </div>
            <button class="btn btn-success mt-3" type="submit" name="simpan_isi" value="1">Simpan isi halaman</button>
        </form>
    </div>
</div>

<div class="card card-admin mb-4 psb-admin-section" id="formulir">
    <div class="card-body">
        <h6>Formulir pendaftaran &amp; dokumen</h6>
        <p class="text-muted small">Atur isian mana yang wajib diisi. Dokumen bisa ditambah, diganti namanya, disembunyikan, atau dijadikan wajib/opsional. Penyimpanan ke Google Drive diatur di bagian bawah. Berkas pendaftar hanya bisa dibuka dari Data Santri PSB.</p>
        <form method="post" id="psbFormulirAdmin">
            <?php csrf_field(); ?>
            <h6 class="mt-2">Isian formulir</h6>
            <div class="table-responsive mb-3">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th>Isian</th>
                            <th>Label di formulir</th>
                            <th>Tampil</th>
                            <th>Wajib diisi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($formulirFields as $key => $field): ?>
                        <tr>
                            <td><code><?= e($key) ?></code></td>
                            <td><input class="form-control form-control-sm" name="formulir_fields[<?= e($key) ?>][label]" value="<?= e($field['label']) ?>"></td>
                            <td>
                                <input type="hidden" name="formulir_fields[<?= e($key) ?>][visible]" value="0">
                                <input class="form-check-input" type="checkbox" name="formulir_fields[<?= e($key) ?>][visible]" value="1" <?= !empty($field['visible']) ? 'checked' : '' ?>>
                            </td>
                            <td>
                                <input type="hidden" name="formulir_fields[<?= e($key) ?>][required]" value="0">
                                <input class="form-check-input" type="checkbox" name="formulir_fields[<?= e($key) ?>][required]" value="1" <?= !empty($field['required']) ? 'checked' : '' ?>>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <h6>Dokumen unggahan</h6>
            <div id="psbFormulirDocs">
                <?php foreach ($formulirDocs as $di => $doc): ?>
                <div class="psb-admin-formulir-doc" data-formulir-doc>
                    <input type="hidden" name="formulir_docs[<?= (int) $di ?>][key]" value="<?= e($doc['key']) ?>">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Nama dokumen</label>
                            <input class="form-control" name="formulir_docs[<?= (int) $di ?>][label]" value="<?= e($doc['label']) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Format file</label>
                            <select class="form-select" name="formulir_docs[<?= (int) $di ?>][accept]">
                                <option value="pdf" <?= $doc['accept'] === 'pdf' ? 'selected' : '' ?>>PDF</option>
                                <option value="image" <?= $doc['accept'] === 'image' ? 'selected' : '' ?>>Gambar</option>
                                <option value="both" <?= $doc['accept'] === 'both' ? 'selected' : '' ?>>PDF atau gambar</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="hidden" name="formulir_docs[<?= (int) $di ?>][visible]" value="0">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" name="formulir_docs[<?= (int) $di ?>][visible]" value="1" id="formulirDocVisible<?= (int) $di ?>" <?= !empty($doc['visible']) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="formulirDocVisible<?= (int) $di ?>">Tampilkan</label>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <input type="hidden" name="formulir_docs[<?= (int) $di ?>][required]" value="0">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" name="formulir_docs[<?= (int) $di ?>][required]" value="1" id="formulirDocRequired<?= (int) $di ?>" <?= !empty($doc['required']) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="formulirDocRequired<?= (int) $di ?>">Wajib</label>
                            </div>
                        </div>
                        <div class="col-md-1 text-md-end">
                            <button type="button" class="btn btn-outline-danger btn-sm" data-remove-doc>Hapus</button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-outline-success btn-sm mt-2" id="psbFormulirAddDoc">Tambah dokumen</button>
            <div class="mt-3">
                <button class="btn btn-success" type="submit" name="simpan_formulir" value="1">Simpan formulir &amp; dokumen</button>
            </div>
        </form>
    </div>
</div>
<template id="psbFormulirDocTpl">
    <div class="psb-admin-formulir-doc" data-formulir-doc>
        <input type="hidden" data-field="key" value="">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Nama dokumen</label>
                <input class="form-control" data-field="label" value="Dokumen baru">
            </div>
            <div class="col-md-3">
                <label class="form-label">Format file</label>
                <select class="form-select" data-field="accept">
                    <option value="pdf" selected>PDF</option>
                    <option value="image">Gambar</option>
                    <option value="both">PDF atau gambar</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="hidden" data-field="visible-off" value="0">
                <div class="form-check mt-4">
                    <input class="form-check-input" type="checkbox" data-field="visible" value="1" checked>
                    <label class="form-check-label">Tampilkan</label>
                </div>
            </div>
            <div class="col-md-2">
                <input type="hidden" data-field="required-off" value="0">
                <div class="form-check mt-4">
                    <input class="form-check-input" type="checkbox" data-field="required" value="1">
                    <label class="form-check-label">Wajib</label>
                </div>
            </div>
            <div class="col-md-1 text-md-end">
                <button type="button" class="btn btn-outline-danger btn-sm" data-remove-doc>Hapus</button>
            </div>
        </div>
    </div>
</template>

<div class="card card-admin mb-4 psb-admin-section" id="drive">
    <div class="card-body">
        <h6>Penyimpanan dokumen ke Google Drive</h6>
        <p class="text-muted small">Untuk Drive pribadi Gmail, hubungkan akun Google pemilik folder. Service Account hanya cukup jika memakai Shared Drive Google Workspace.</p>
        <div class="alert <?= $driveReady ? 'alert-success' : 'alert-secondary' ?> py-2">
            Status:
            <?php if ($driveReady && $driveOauthConnected): ?>
            Aktif. Dokumen baru akan diunggah ke Google Drive<?= $driveOauthEmail !== '' ? ' milik ' . e($driveOauthEmail) : '' ?>.
            <?php elseif ($driveOauthConnected && $driveFolderId !== ''): ?>
            Akun Google sudah terhubung. Centang aktifkan, simpan, lalu tes koneksi.
            <?php elseif ($driveFolderId !== ''): ?>
            Folder sudah tersimpan. Lanjut hubungkan akun Google pemilik folder.
            <?php else: ?>
            Belum tersambung. Ikuti langkah di bawah.
            <?php endif; ?>
        </div>
        <ol class="small mb-3">
            <li>Google Drive API sudah bisa tetap aktif di project yang sama.</li>
            <li>Buka <strong>APIs &amp; Services → OAuth consent screen</strong>, isi nama aplikasi, lalu simpan.</li>
            <li>Buka <strong>Credentials → Create credentials → OAuth client ID</strong>.</li>
            <li>Pilih tipe <strong>Web application</strong>.</li>
            <li>Di <strong>Authorized redirect URIs</strong>, tempel: <code><?= e($driveRedirectUri) ?></code></li>
            <li>Salin Client ID dan Client Secret, tempel di bawah, lalu simpan.</li>
            <li>Klik <strong>Hubungkan Google Drive</strong>, masuk dengan akun pemilik folder, lalu izinkan akses.</li>
            <li>Centang aktifkan, simpan, lalu tekan <strong>Tes koneksi</strong>.</li>
        </ol>
        <form method="post" enctype="multipart/form-data">
            <?php csrf_field(); ?>
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" name="psb_drive_enabled" value="1" id="psb_drive_enabled" <?= (($s['psb_drive_enabled'] ?? '0') === '1') ? 'checked' : '' ?>>
                <label class="form-check-label" for="psb_drive_enabled">Aktifkan unggah dokumen ke Google Drive</label>
            </div>
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" name="psb_drive_keep_local" value="1" id="psb_drive_keep_local" <?= (($s['psb_drive_keep_local'] ?? '1') !== '0') ? 'checked' : '' ?>>
                <label class="form-check-label" for="psb_drive_keep_local">Simpan juga salinan di server sebagai cadangan</label>
            </div>
            <div class="mb-3">
                <label class="form-label">Folder ID atau URL folder Drive</label>
                <input class="form-control" name="psb_drive_folder_id" value="<?= e((string) ($s['psb_drive_folder_id'] ?? '')) ?>" placeholder="https://drive.google.com/drive/folders/...">
            </div>
            <div class="mb-3">
                <label class="form-label">OAuth Client ID</label>
                <input class="form-control" name="psb_drive_client_id" value="<?= e((string) ($driveOauthClient['client_id'] ?? '')) ?>" autocomplete="off">
            </div>
            <div class="mb-3">
                <label class="form-label">OAuth Client Secret</label>
                <input class="form-control" type="password" name="psb_drive_client_secret" value="" placeholder="<?= $driveOauthClient ? 'Secret sudah tersimpan. Isi hanya jika ingin mengganti.' : 'Tempel Client Secret' ?>" autocomplete="off">
            </div>
            <div class="mb-3">
                <label class="form-label">File JSON Service Account, opsional untuk Shared Drive</label>
                <input class="form-control" type="file" name="psb_drive_json" accept="application/json,.json">
                <?php if ($driveEmail !== ''): ?>
                <div class="form-text">Kunci Service Account tersimpan untuk <code><?= e($driveEmail) ?></code>. Untuk Gmail pribadi, tetap hubungkan akun Google. <a href="?hapus_drive_json=1&token=<?= e(csrf_token()) ?>" onclick="return confirm('Hapus kunci Drive?')">Hapus kunci</a></div>
                <?php endif; ?>
            </div>
            <button class="btn btn-success" type="submit" name="simpan_drive" value="1">Simpan pengaturan Drive</button>
            <button class="btn btn-outline-primary" type="submit" name="tes_drive" value="1">Tes koneksi</button>
            <?php if ($driveOauthClient): ?>
            <a class="btn btn-outline-success" href="psb-drive-oauth.php?mulai=1">Hubungkan Google Drive</a>
            <?php endif; ?>
            <?php if ($driveOauthConnected): ?>
            <a class="btn btn-outline-danger" href="?putus_drive_oauth=1&token=<?= e(csrf_token()) ?>" onclick="return confirm('Putuskan akun Google Drive?')">Putuskan akun Google</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="card card-admin mb-4 psb-admin-section" id="galeri">
    <div class="card-body">
        <h6>Galeri foto halaman penerimaan</h6>
        <p class="text-muted small mb-3">Foto di sini tampil di bagian Galeri. Bisa juga dikelola di <a href="gallery.php?type=penerimaan">Galeri Foto → Penerimaan</a>.</p>
        <form method="post" enctype="multipart/form-data" class="mb-4">
            <?php csrf_field(); ?>
            <div class="row g-3 align-items-end">
                <div class="col-md-4"><label class="form-label">Judul foto</label><input class="form-control" name="title" required></div>
                <div class="col-md-4"><label class="form-label">Unggah foto</label><input type="file" class="form-control" name="image_file" accept="image/jpeg,image/png,image/webp"></div>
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

<div class="card card-admin mb-4 psb-admin-section" id="biaya">
    <div class="card-body">
        <h6>Informasi biaya</h6>
        <p class="text-muted small">Kelompokkan pembayaran per jenjang. Nama jenjang bisa diedit. Total jenjang di halaman pengguna = biaya umum + biaya bulanan jenjang itu. Hilangkan centang <strong>Tampilkan</strong> untuk menyembunyikan bagian atau item.</p>
        <form method="post" id="psbBiayaForm">
            <?php csrf_field(); ?>
            <div id="psbBiayaGroups">
                <?php foreach ($biayaGroups as $gi => $group): ?>
                <div class="psb-admin-biaya-group" data-biaya-group>
                    <div class="row g-2 align-items-end mb-2">
                        <div class="col-md-4">
                            <label class="form-label">Nama bagian / jenjang</label>
                            <input class="form-control" name="biaya_groups[<?= (int) $gi ?>][title]" value="<?= e($group['title']) ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Jenis</label>
                            <select class="form-select" name="biaya_groups[<?= (int) $gi ?>][role]">
                                <option value="umum" <?= psb_biaya_role($group) === 'umum' ? 'selected' : '' ?>>Umum</option>
                                <option value="jenjang" <?= psb_biaya_role($group) === 'jenjang' ? 'selected' : '' ?>>Jenjang</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Warna bagian</label>
                            <input type="color" class="form-control form-control-color" name="biaya_groups[<?= (int) $gi ?>][color]" value="<?= e($group['color']) ?>">
                        </div>
                        <div class="col-md-2">
                            <input type="hidden" name="biaya_groups[<?= (int) $gi ?>][visible]" value="0">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" name="biaya_groups[<?= (int) $gi ?>][visible]" value="1" id="biayaGroupVisible<?= (int) $gi ?>" <?= !empty($group['visible']) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="biayaGroupVisible<?= (int) $gi ?>">Tampilkan</label>
                            </div>
                        </div>
                        <div class="col-md-2 text-md-end">
                            <button type="button" class="btn btn-outline-danger btn-sm" data-remove-group>Hapus bagian</button>
                        </div>
                    </div>
                    <div data-biaya-items>
                        <?php foreach ($group['items'] as $ii => $item): ?>
                        <div class="row g-2 align-items-end mb-2" data-biaya-item>
                            <div class="col-md-4">
                                <label class="form-label">Nama item</label>
                                <input class="form-control" name="biaya_groups[<?= (int) $gi ?>][items][<?= (int) $ii ?>][name]" value="<?= e($item['name']) ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Rincian</label>
                                <input class="form-control" name="biaya_groups[<?= (int) $gi ?>][items][<?= (int) $ii ?>][detail]" value="<?= e($item['detail']) ?>">
                            </div>
                            <div class="col-md-2">
                                <input type="hidden" name="biaya_groups[<?= (int) $gi ?>][items][<?= (int) $ii ?>][visible]" value="0">
                                <div class="form-check mt-4">
                                    <input class="form-check-input" type="checkbox" name="biaya_groups[<?= (int) $gi ?>][items][<?= (int) $ii ?>][visible]" value="1" id="biayaItemVisible<?= (int) $gi ?>_<?= (int) $ii ?>" <?= !empty($item['visible']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="biayaItemVisible<?= (int) $gi ?>_<?= (int) $ii ?>">Tampilkan</label>
                                </div>
                            </div>
                            <div class="col-md-2 text-md-end">
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-remove-item>Hapus item</button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-outline-primary btn-sm" data-add-item>Tambah item</button>
                </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-outline-success btn-sm mt-2" id="psbBiayaAddGroup">Tambah bagian</button>
            <div class="row g-3 mt-2">
                <div class="col-12"><label class="form-label">Rekening / cara bayar</label><textarea class="form-control" name="biaya_rekening" rows="2"><?= e($s['biaya_rekening'] ?? '') ?></textarea></div>
                <div class="col-12"><label class="form-label">Catatan</label><textarea class="form-control" name="biaya_catatan" rows="2"><?= e($s['biaya_catatan'] ?? '') ?></textarea></div>
            </div>
            <button class="btn btn-success mt-3" type="submit" name="simpan_biaya" value="1">Simpan biaya</button>
        </form>
    </div>
</div>
<template id="psbBiayaGroupTpl">
    <div class="psb-admin-biaya-group" data-biaya-group>
        <div class="row g-2 align-items-end mb-2">
            <div class="col-md-4">
                <label class="form-label">Nama bagian / jenjang</label>
                <input class="form-control" data-field="title" value="Jenjang baru">
            </div>
            <div class="col-md-2">
                <label class="form-label">Jenis</label>
                <select class="form-select" data-field="role">
                    <option value="umum">Umum</option>
                    <option value="jenjang" selected>Jenjang</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Warna bagian</label>
                <input type="color" class="form-control form-control-color" data-field="color" value="#1d4e89">
            </div>
            <div class="col-md-2">
                <input type="hidden" data-field="visible-off" value="0">
                <div class="form-check mt-4">
                    <input class="form-check-input" type="checkbox" data-field="visible" value="1" checked>
                    <label class="form-check-label">Tampilkan</label>
                </div>
            </div>
            <div class="col-md-2 text-md-end">
                <button type="button" class="btn btn-outline-danger btn-sm" data-remove-group>Hapus bagian</button>
            </div>
        </div>
        <div data-biaya-items></div>
        <button type="button" class="btn btn-outline-primary btn-sm" data-add-item>Tambah item</button>
    </div>
</template>
<template id="psbBiayaItemTpl">
    <div class="row g-2 align-items-end mb-2" data-biaya-item>
        <div class="col-md-4">
            <label class="form-label">Nama item</label>
            <input class="form-control" data-field="name" value="">
        </div>
        <div class="col-md-4">
            <label class="form-label">Rincian</label>
            <input class="form-control" data-field="detail" value="">
        </div>
        <div class="col-md-2">
            <input type="hidden" data-field="visible-off" value="0">
            <div class="form-check mt-4">
                <input class="form-check-input" type="checkbox" data-field="visible" value="1" checked>
                <label class="form-check-label">Tampilkan</label>
            </div>
        </div>
        <div class="col-md-2 text-md-end">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-remove-item>Hapus item</button>
        </div>
    </div>
</template>
<div class="card card-admin psb-admin-section" id="psb-data">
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
    var putriFile = document.getElementById('psbPutriFile');
    var putriUrl = document.getElementById('psbPutriUrl');
    var putriThumb = document.getElementById('psbPutriThumb');
    var heroVh = document.getElementById('psbHeroVh');
    var heroVhVal = document.getElementById('psbHeroVhVal');
    var heroSantriPct = document.getElementById('psbHeroSantriPct');
    var heroSantriPctVal = document.getElementById('psbHeroSantriPctVal');
    var heroFocus = document.getElementById('psbHeroFocus');
    var previewBg = document.getElementById('psbPreviewBg');
    var previewKicker = document.getElementById('psbPreviewKicker');
    var previewTitle = document.getElementById('psbPreviewTitle');
    var previewLead = document.getElementById('psbPreviewLead');
    var bannerSrc = preview.getAttribute('data-banner-src') || '';
    if (!form || !preview || !xInput || !yInput) return;

    function val(name) {
        var el = form.querySelector('[name="' + name + '"]');
        return el ? el.value : '';
    }
    function heroBg() {
        return val('psb_color_navy') || '#337048';
    }
    function focusPosition() {
        var focus = heroFocus ? heroFocus.value : 'tengah';
        if (focus === 'atas') return 'center top';
        if (focus === 'bawah') return 'center bottom';
        return 'center center';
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
        preview.style.backgroundSize = 'auto';
        preview.style.backgroundPosition = 'center';
        if (previewBg) {
            previewBg.style.backgroundImage = bannerSrc ? 'url("' + bannerSrc.replace(/"/g, '\\"') + '")' : 'none';
            previewBg.style.backgroundPosition = focusPosition();
        }
        if (previewKicker) previewKicker.textContent = val('psb_hero_kicker');
        if (previewTitle) previewTitle.textContent = val('psb_hero_title');
        if (previewLead) previewLead.textContent = val('psb_hero_lead');
        if (gradPreview) gradPreview.style.background = 'linear-gradient(' + (angle ? angle.value : '160') + 'deg, ' + val('psb_color_grad_from') + ', ' + val('psb_color_grad_to') + ')';
        if (overlayVal && overlay) overlayVal.textContent = overlay.value;
        var vh = heroVh ? parseInt(heroVh.value, 10) : 75;
        if (isNaN(vh)) vh = 75;
        preview.style.setProperty('--tinggi-hero', vh + 'vh');
        preview.style.height = Math.max(220, Math.round(vh * 4.2)) + 'px';
        if (heroVhVal && heroVh) heroVhVal.textContent = heroVh.value;
        if (heroSantriPctVal && heroSantriPct) heroSantriPctVal.textContent = heroSantriPct.value;
        if (img) {
            var santriPct = heroSantriPct ? parseInt(heroSantriPct.value, 10) : 70;
            if (isNaN(santriPct)) santriPct = 70;
            img.style.left = xInput.value + '%';
            img.style.top = 'auto';
            img.style.bottom = '0';
            img.style.height = santriPct + '%';
            img.style.maxHeight = santriPct + '%';
            img.style.transform = 'translateX(-' + xInput.value + '%)';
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
    if (putriFile) {
        putriFile.addEventListener('change', function () {
            var file = putriFile.files && putriFile.files[0];
            if (!file || !putriThumb) return;
            putriThumb.src = URL.createObjectURL(file);
            putriThumb.classList.remove('d-none');
        });
    }
    if (putriUrl) {
        putriUrl.addEventListener('input', function () {
            if (!putriUrl.value || !putriThumb) return;
            putriThumb.src = putriUrl.value;
            putriThumb.classList.remove('d-none');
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
(function () {
    var wrap = document.getElementById('psbBiayaGroups');
    var form = document.getElementById('psbBiayaForm');
    var groupTpl = document.getElementById('psbBiayaGroupTpl');
    var itemTpl = document.getElementById('psbBiayaItemTpl');
    var addGroup = document.getElementById('psbBiayaAddGroup');
    if (!wrap || !form || !groupTpl || !itemTpl) return;

    function paintGroup(group) {
        var color = group.querySelector('[data-field="color"], input[type="color"]');
        if (color) group.style.borderLeftColor = color.value;
    }
    function reindex() {
        wrap.querySelectorAll('[data-biaya-group]').forEach(function (group, gi) {
            var title = group.querySelector('[name*="[title]"], [data-field="title"]');
            var role = group.querySelector('[name*="[role]"], [data-field="role"]');
            var color = group.querySelector('[name*="[color]"], [data-field="color"]');
            var visibleOff = group.querySelector('[name*="[visible]"][type="hidden"], [data-field="visible-off"]');
            var visible = group.querySelector('[name*="[visible]"][type="checkbox"], [data-field="visible"]');
            if (title) title.name = 'biaya_groups[' + gi + '][title]';
            if (role) role.name = 'biaya_groups[' + gi + '][role]';
            if (color) color.name = 'biaya_groups[' + gi + '][color]';
            if (visibleOff) visibleOff.name = 'biaya_groups[' + gi + '][visible]';
            if (visible) {
                visible.name = 'biaya_groups[' + gi + '][visible]';
                visible.id = 'biayaGroupVisible' + gi;
            }
            group.querySelectorAll('[data-biaya-item]').forEach(function (item, ii) {
                var name = item.querySelector('[name*="[name]"], [data-field="name"]');
                var detail = item.querySelector('[name*="[detail]"], [data-field="detail"]');
                var itemOff = item.querySelector('[name*="[visible]"][type="hidden"], [data-field="visible-off"]');
                var itemOn = item.querySelector('[name*="[visible]"][type="checkbox"], [data-field="visible"]');
                if (name) name.name = 'biaya_groups[' + gi + '][items][' + ii + '][name]';
                if (detail) detail.name = 'biaya_groups[' + gi + '][items][' + ii + '][detail]';
                if (itemOff) itemOff.name = 'biaya_groups[' + gi + '][items][' + ii + '][visible]';
                if (itemOn) {
                    itemOn.name = 'biaya_groups[' + gi + '][items][' + ii + '][visible]';
                    itemOn.id = 'biayaItemVisible' + gi + '_' + ii;
                }
            });
            paintGroup(group);
        });
    }
    function addItem(group) {
        var holder = group.querySelector('[data-biaya-items]');
        if (!holder) return;
        holder.appendChild(itemTpl.content.cloneNode(true));
        reindex();
    }
    wrap.querySelectorAll('[data-biaya-group]').forEach(paintGroup);
    wrap.addEventListener('click', function (ev) {
        var btn = ev.target.closest('button');
        if (!btn) return;
        var group = btn.closest('[data-biaya-group]');
        if (btn.hasAttribute('data-add-item') && group) addItem(group);
        if (btn.hasAttribute('data-remove-item')) {
            var item = btn.closest('[data-biaya-item]');
            if (item) item.remove();
            reindex();
        }
        if (btn.hasAttribute('data-remove-group') && group) {
            group.remove();
            reindex();
        }
    });
    wrap.addEventListener('input', function (ev) {
        if (ev.target && ev.target.matches('input[type="color"]')) {
            var group = ev.target.closest('[data-biaya-group]');
            if (group) paintGroup(group);
        }
    });
    if (addGroup) {
        addGroup.addEventListener('click', function () {
            wrap.appendChild(groupTpl.content.cloneNode(true));
            var groups = wrap.querySelectorAll('[data-biaya-group]');
            addItem(groups[groups.length - 1]);
        });
    }
    form.addEventListener('submit', reindex);
    reindex();
})();
</script>
<script>
(function () {
    var wrap = document.getElementById('psbFormulirDocs');
    var addBtn = document.getElementById('psbFormulirAddDoc');
    var tpl = document.getElementById('psbFormulirDocTpl');
    var form = document.getElementById('psbFormulirAdmin');
    if (!wrap || !tpl || !form) return;

    function reindexDocs() {
        wrap.querySelectorAll('[data-formulir-doc]').forEach(function (row, i) {
            row.querySelectorAll('[name], [data-field]').forEach(function (el) {
                var field = el.getAttribute('data-field');
                if (!field) {
                    var name = el.getAttribute('name') || '';
                    var match = name.match(/\[(key|label|accept|visible|required)\]$/);
                    field = match ? match[1] : '';
                }
                if (!field || field === 'visible-off' || field === 'required-off') {
                    if (field === 'visible-off') el.setAttribute('name', 'formulir_docs[' + i + '][visible]');
                    if (field === 'required-off') el.setAttribute('name', 'formulir_docs[' + i + '][required]');
                    return;
                }
                el.setAttribute('name', 'formulir_docs[' + i + '][' + field + ']');
            });
        });
    }

    if (addBtn) {
        addBtn.addEventListener('click', function () {
            wrap.appendChild(tpl.content.cloneNode(true));
            reindexDocs();
        });
    }
    wrap.addEventListener('click', function (ev) {
        var btn = ev.target.closest('[data-remove-doc]');
        if (!btn) return;
        var row = btn.closest('[data-formulir-doc]');
        if (row) row.remove();
        reindexDocs();
    });
    form.addEventListener('submit', reindexDocs);
    reindexDocs();
})();
</script>
<script src="assets/psb-sections.js?v=<?= e((string) filemtime(__DIR__ . '/assets/psb-sections.js')) ?>"></script>
<?php admin_footer(); ?>
