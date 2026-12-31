<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    content()->saveSettings([
        'footer_address' => trim($_POST['footer_address'] ?? ''),
        'footer_phone' => trim($_POST['footer_phone'] ?? ''),
        'footer_email' => trim($_POST['footer_email'] ?? ''),
        'footer_whatsapp' => (static function (): string {
            $phone = preg_replace('/\D+/', '', (string) ($_POST['footer_phone'] ?? '')) ?? '';
            if ($phone === '') {
                return trim((string) ($_POST['footer_whatsapp'] ?? ''));
            }
            if (str_starts_with($phone, '0')) {
                $phone = '62' . substr($phone, 1);
            }
            return 'https://wa.me/' . $phone;
        })(),
        'footer_facebook' => trim($_POST['footer_facebook'] ?? ''),
        'footer_instagram' => trim($_POST['footer_instagram'] ?? ''),
        'footer_youtube' => trim($_POST['footer_youtube'] ?? ''),
        'footer_copyright' => trim($_POST['footer_copyright'] ?? ''),
        'map_asrama1_title' => trim($_POST['map_asrama1_title'] ?? ''),
        'map_asrama1_query' => trim($_POST['map_asrama1_query'] ?? ''),
        'map_asrama2_title' => trim($_POST['map_asrama2_title'] ?? ''),
        'map_asrama2_query' => trim($_POST['map_asrama2_query'] ?? ''),
    ]);
    flash('success', 'Footer berhasil disimpan.');
    redirect('settings-footer.php');
}

$s = content()->getSettings();
admin_header('Footer & Kontak');
?>
<div class="card card-admin">
    <div class="card-body">
        <form method="post">
            <?php csrf_field(); ?>
            <div class="mb-3">
                <label class="form-label">Alamat</label>
                <textarea name="footer_address" class="form-control" rows="2"><?= e($s['footer_address'] ?? '') ?></textarea>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">Judul maps Asrama 1</label>
                    <input type="text" name="map_asrama1_title" class="form-control" value="<?= e($s['map_asrama1_title'] ?? 'Asrama 1 Randukuning') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Koordinat atau link maps Asrama 1</label>
                    <input type="text" name="map_asrama1_query" class="form-control" value="<?= e(array_key_exists('map_asrama1_query', $s) ? (string) $s['map_asrama1_query'] : maps_default_asrama1_query()) ?>">
                    <div class="form-text">Contoh: -7.551679, 110.300825 atau link Google Maps.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Judul maps Asrama 2</label>
                    <input type="text" name="map_asrama2_title" class="form-control" value="<?= e($s['map_asrama2_title'] ?? 'Asrama 2 Watusari') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Koordinat atau link maps Asrama 2</label>
                    <input type="text" name="map_asrama2_query" class="form-control" value="<?= e(array_key_exists('map_asrama2_query', $s) ? (string) $s['map_asrama2_query'] : maps_default_asrama2_query()) ?>">
                    <div class="form-text">Contoh: -7.5560336, 110.3003404 atau link Google Maps. Kosongkan untuk menyembunyikan kartu.</div>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Nomor WhatsApp</label><input type="text" name="footer_phone" class="form-control" value="<?= e($s['footer_phone'] ?? '') ?>"></div>
                <div class="col-md-4"><label class="form-label">Email</label><input type="email" name="footer_email" class="form-control" value="<?= e($s['footer_email'] ?? '') ?>"></div>
                <input type="hidden" name="footer_whatsapp" value="<?= e($s['footer_whatsapp'] ?? '') ?>">
                <div class="col-md-4"><label class="form-label">Facebook</label><input type="url" name="footer_facebook" class="form-control" value="<?= e($s['footer_facebook'] ?? '') ?>"></div>
                <div class="col-md-4"><label class="form-label">Instagram</label><input type="url" name="footer_instagram" class="form-control" value="<?= e($s['footer_instagram'] ?? '') ?>"></div>
                <div class="col-md-4"><label class="form-label">YouTube</label><input type="url" name="footer_youtube" class="form-control" value="<?= e($s['footer_youtube'] ?? '') ?>"></div>
                <div class="col-12"><label class="form-label">Teks Copyright</label><input type="text" name="footer_copyright" class="form-control" value="<?= e($s['footer_copyright'] ?? '') ?>"></div>
            </div>
            <button type="submit" class="btn btn-success mt-3">Simpan</button>
        </form>
    </div>
</div>
<?php admin_footer(); ?>
