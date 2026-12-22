<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';

if (isset($_GET['delete']) && verify_csrf($_GET['token'] ?? '')) {
    content()->deleteTwibbonCampaign((int) $_GET['delete']);
    flash('success', 'Kampanye twibbon dihapus.');
    redirect('twibbon.php');
}

if (isset($_GET['toggle']) && verify_csrf($_GET['token'] ?? '')) {
    content()->toggleTwibbonCampaign((int) $_GET['toggle']);
    flash('success', 'Status kampanye diperbarui.');
    redirect('twibbon.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    try {
        $title = trim($_POST['title'] ?? '');
        if ($title === '') {
            throw new RuntimeException('Judul kampanye wajib diisi.');
        }

        $slugInput = trim($_POST['slug'] ?? '');
        $slug = slugify($slugInput !== '' ? $slugInput : $title);
        if ($slug === '') {
            throw new RuntimeException('Link custom tidak valid. Gunakan huruf, angka, atau tanda hubung.');
        }
        if (content()->twibbonSlugExists($slug)) {
            throw new RuntimeException('Link custom sudah dipakai. Pilih slug lain.');
        }

        $framePath = handle_twibbon_frame_upload('frame_file');

        content()->saveTwibbonCampaign([
            'slug' => $slug,
            'title' => $title,
            'description' => trim($_POST['description'] ?? '') ?: null,
            'frame_path' => $framePath,
            'caption_template' => trim($_POST['caption_template'] ?? '') ?: null,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ]);
        flash('success', 'Kampanye twibbon disimpan.');
        redirect('twibbon.php');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
        redirect('twibbon.php');
    }
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

admin_header('Twibbon');
?>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card card-admin"><div class="card-body">
            <h2 class="h6 mb-3">Buat Kampanye Baru</h2>
            <form method="post" enctype="multipart/form-data">
                <?php csrf_field(); ?>
                <div class="mb-2">
                    <label class="form-label">Judul</label>
                    <input type="text" name="title" id="twibbon-title" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Link Custom / Slug</label>
                    <input type="text" name="slug" id="twibbon-slug" class="form-control" placeholder="otomatis dari judul jika dikosongkan" pattern="[a-z0-9-]*">
                    <div class="form-text">Huruf kecil dan tanda hubung. Contoh: <code>haflah-2026</code> → <code>/twibbon/haflah-2026</code></div>
                </div>
                <div class="mb-2">
                    <label class="form-label">Deskripsi singkat</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label">Template Caption</label>
                    <textarea name="caption_template" class="form-control" rows="4" placeholder="Teks yang bisa disalin pengguna untuk sosmed / WhatsApp"></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label">Frame PNG transparan</label>
                    <input type="file" name="frame_file" class="form-control" accept="image/png" required>
                    <div class="form-text">Wajib PNG. Disarankan ukuran 1080×1080 px dengan latar transparan.</div>
                </div>
                <div class="form-check mb-3">
                    <input type="checkbox" name="is_active" id="twibbon-active" checked>
                    <label for="twibbon-active">Aktif</label>
                </div>
                <button type="submit" class="btn btn-success btn-sm">Simpan Kampanye</button>
            </form>
        </div></div>
    </div>
    <div class="col-lg-7">
        <?php
        $campaigns = [];
        try {
            $campaigns = content()->allTwibbonCampaigns();
        } catch (Throwable $e) {
            echo '<div class="alert alert-warning">Tabel twibbon belum ada. Jalankan <code>database/migrate_twibbon.sql</code> di phpMyAdmin.</div>';
        }
        ?>
        <?php if (!$campaigns): ?>
        <div class="card card-admin"><div class="card-body text-muted">Belum ada kampanye twibbon.</div></div>
        <?php endif; ?>
        <?php foreach ($campaigns as $item): ?>
        <?php
            $publicPath = public_url('twibbon/' . $item['slug']);
            $publicAbs = $scheme . '://' . $host . $publicPath;
        ?>
        <div class="card card-admin mb-2"><div class="card-body d-flex gap-3 align-items-start">
            <img src="<?= e(twibbon_frame_url($item['frame_path'] ?? '')) ?>" class="preview-thumb" alt="" style="width:72px;height:72px;object-fit:contain;background:#f4f6f8;border-radius:8px;">
            <div class="flex-grow-1">
                <span class="badge <?= !empty($item['is_active']) ? 'bg-success' : 'bg-secondary' ?>">
                    <?= !empty($item['is_active']) ? 'Aktif' : 'Nonaktif' ?>
                </span>
                <strong class="d-block"><?= e($item['title']) ?></strong>
                <small class="text-muted d-block">/twibbon/<?= e($item['slug']) ?></small>
                <?php if (!empty($item['description'])): ?>
                <small class="text-muted"><?= e($item['description']) ?></small>
                <?php endif; ?>
            </div>
            <div class="d-flex flex-column gap-1">
                <button type="button" class="btn btn-sm btn-outline-secondary btn-copy-link" data-link="<?= e($publicAbs) ?>">Salin Link</button>
                <a href="<?= e($publicPath) ?>" class="btn btn-sm btn-outline-primary" target="_blank">Buka</a>
                <a href="?toggle=<?= (int) $item['id'] ?>&token=<?= e(csrf_token()) ?>" class="btn btn-sm btn-outline-warning">
                    <?= !empty($item['is_active']) ? 'Nonaktifkan' : 'Aktifkan' ?>
                </a>
                <a href="?delete=<?= (int) $item['id'] ?>&token=<?= e(csrf_token()) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus kampanye ini beserta file frame?')">Hapus</a>
            </div>
        </div></div>
        <?php endforeach; ?>
    </div>
</div>
<script>
(function () {
    var titleInput = document.getElementById('twibbon-title');
    var slugInput = document.getElementById('twibbon-slug');
    function slugify(text) {
        return String(text || '')
            .toLowerCase()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/[\s-]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }
    if (titleInput && slugInput) {
        titleInput.addEventListener('input', function () {
            if (!slugInput.dataset.manual) {
                slugInput.value = slugify(titleInput.value);
            }
        });
        slugInput.addEventListener('input', function () {
            slugInput.dataset.manual = slugInput.value ? '1' : '';
            slugInput.value = slugify(slugInput.value);
        });
    }
    document.querySelectorAll('.btn-copy-link').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var link = btn.getAttribute('data-link') || '';
            function done() {
                var original = btn.textContent;
                btn.textContent = 'Tersalin';
                setTimeout(function () { btn.textContent = original; }, 1500);
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(link).then(done).catch(function () {
                    window.prompt('Salin link kampanye:', link);
                });
            } else {
                window.prompt('Salin link kampanye:', link);
            }
        });
    });
})();
</script>
<?php admin_footer(); ?>
