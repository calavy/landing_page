<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/layout.php';

$s = content()->getSettings();
$defaults = psb_theme_defaults();
$labels = psb_theme_labels();
$colors = psb_theme_colors($s);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    if (isset($_POST['kembalikan'])) {
        $save = $defaults;
        $save['psb_color_navy'] = $defaults['psb_theme_primary'];
        $save['psb_color_gold'] = $defaults['psb_theme_accent'];
        $save['psb_color_cream'] = $defaults['psb_theme_page'];
        content()->saveSettings($save);
        flash('success', 'Warna tema dikembalikan ke hijau dan emas.');
        redirect('warna-tema.php');
    }

    $save = [];
    $invalid = [];
    foreach (array_keys($defaults) as $key) {
        $value = strtolower(trim((string) ($_POST[$key] ?? '')));
        if (!psb_hex_is_valid($value)) {
            $invalid[] = $labels[$key];
            continue;
        }
        $save[$key] = $value;
    }
    if ($invalid !== []) {
        flash('error', 'Warna harus kode #RRGGBB: ' . implode(', ', $invalid) . '.');
        redirect('warna-tema.php');
    }
    $save['psb_color_navy'] = $save['psb_theme_primary'];
    $save['psb_color_gold'] = $save['psb_theme_accent'];
    $save['psb_color_cream'] = $save['psb_theme_page'];
    content()->saveSettings($save);
    $warnings = psb_theme_contrast_warnings($save);
    if ($warnings !== []) {
        flash('error', 'Warna disimpan, tetapi ada teks yang sulit dibaca. ' . implode(' ', $warnings));
    } else {
        flash('success', 'Warna tema berhasil disimpan.');
    }
    redirect('warna-tema.php');
}

$warnings = psb_theme_contrast_warnings($colors);
admin_header('Warna Tema');
?>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card card-admin">
            <div class="card-body">
                <p class="text-muted small">Warna ini dipakai di index.php, pendaftaran.php, formulir.php, dan biaya.php. Kode warna harus #RRGGBB.</p>
                <?php if ($warnings !== []): ?>
                <div class="alert alert-warning">
                    <strong>Teks sulit dibaca.</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($warnings as $warning): ?>
                        <li><?= e($warning) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                <form method="post" id="warnaTemaForm">
                    <?php csrf_field(); ?>
                    <?php foreach ($labels as $key => $label): ?>
                    <div class="mb-3">
                        <label class="form-label" for="<?= e($key) ?>"><?= e($label) ?></label>
                        <div class="d-flex gap-2 align-items-center">
                            <input type="color" class="form-control form-control-color" id="<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e($colors[$key]) ?>" data-theme-picker>
                            <input type="text" class="form-control" value="<?= e($colors[$key]) ?>" maxlength="7" data-theme-text="<?= e($key) ?>" spellcheck="false">
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <div class="alert alert-warning d-none" id="warnaTemaLiveWarn"></div>
                    <button type="submit" class="btn btn-success">Simpan</button>
                    <button type="submit" class="btn btn-outline-secondary" name="kembalikan" value="1" formnovalidate>Kembalikan ke warna awal</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card card-admin">
            <div class="card-body">
                <h6 class="mb-3">Pratinjau</h6>
                <div id="warnaTemaPreview" class="border rounded overflow-hidden">
                    <div data-preview="header" style="padding:0.9rem 1rem;display:flex;justify-content:space-between;align-items:center;">
                        <strong>A.P.I Nailul Muna</strong>
                        <span data-preview="cta" style="border-radius:999px;padding:0.35rem 0.8rem;font-weight:600;">Daftar Sekarang</span>
                    </div>
                    <div data-preview="page" style="padding:1.1rem;">
                        <p data-preview="text" class="mb-2">Kenali program dan fasilitas pondok, lalu daftar secara online.</p>
                        <div data-preview="card" style="border-radius:0.8rem;padding:1rem;margin-bottom:0.8rem;">
                            <strong>Kartu informasi</strong>
                            <p class="mb-0 mt-1">Contoh teks di atas latar kartu.</p>
                        </div>
                        <span data-preview="button" style="display:inline-block;border-radius:999px;padding:0.45rem 0.9rem;font-weight:600;">Isi Formulir</span>
                    </div>
                </div>
                <p class="form-text mt-2 mb-0">Pratinjau berubah saat pemilih warna digeser. Tekan Simpan agar tampil di halaman publik.</p>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var defaults = <?= json_encode($defaults, JSON_UNESCAPED_UNICODE) ?>;
    var form = document.getElementById('warnaTemaForm');
    var preview = document.getElementById('warnaTemaPreview');
    var liveWarn = document.getElementById('warnaTemaLiveWarn');
    if (!form || !preview) return;

    function hexOk(value) {
        return /^#[0-9A-Fa-f]{6}$/.test(value);
    }
    function channel(c) {
        c = c / 255;
        return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
    }
    function luminance(hex) {
        var n = hex.replace('#', '');
        var r = parseInt(n.slice(0, 2), 16);
        var g = parseInt(n.slice(2, 4), 16);
        var b = parseInt(n.slice(4, 6), 16);
        return 0.2126 * channel(r) + 0.7152 * channel(g) + 0.0722 * channel(b);
    }
    function contrast(a, b) {
        var l1 = luminance(a);
        var l2 = luminance(b);
        var lighter = Math.max(l1, l2);
        var darker = Math.min(l1, l2);
        return (lighter + 0.05) / (darker + 0.05);
    }
    function current() {
        var out = {};
        Object.keys(defaults).forEach(function (key) {
            var picker = document.getElementById(key);
            out[key] = picker ? picker.value : defaults[key];
        });
        return out;
    }
    function paint() {
        var c = current();
        var header = preview.querySelector('[data-preview="header"]');
        var page = preview.querySelector('[data-preview="page"]');
        var card = preview.querySelector('[data-preview="card"]');
        var text = preview.querySelector('[data-preview="text"]');
        var button = preview.querySelector('[data-preview="button"]');
        var cta = preview.querySelector('[data-preview="cta"]');
        header.style.background = c.psb_theme_primary;
        header.style.color = contrast('#ffffff', c.psb_theme_primary) >= contrast('#1a3f2c', c.psb_theme_primary) ? '#ffffff' : '#1a3f2c';
        page.style.background = c.psb_theme_page;
        page.style.color = c.psb_theme_text;
        text.style.color = c.psb_theme_text;
        card.style.background = c.psb_theme_card;
        card.style.color = c.psb_theme_text;
        button.style.background = c.psb_theme_accent;
        button.style.color = c.psb_theme_button_text;
        cta.style.background = c.psb_theme_accent;
        cta.style.color = c.psb_theme_button_text;

        var headerText = contrast('#ffffff', c.psb_theme_primary) >= contrast('#1a3f2c', c.psb_theme_primary) ? '#ffffff' : '#1a3f2c';
        var pairs = [
            ['Teks di latar halaman', c.psb_theme_text, c.psb_theme_page],
            ['Teks di latar kartu', c.psb_theme_text, c.psb_theme_card],
            ['Teks tombol di warna aksen', c.psb_theme_button_text, c.psb_theme_accent],
            ['Teks header di warna utama', headerText, c.psb_theme_primary]
        ];
        var warns = [];
        pairs.forEach(function (pair) {
            var ratio = contrast(pair[1], pair[2]);
            if (ratio < 4.5) {
                warns.push(pair[0] + ' kontrasnya ' + ratio.toFixed(2).replace('.', ',') + ':1, di bawah 4,5:1.');
            }
        });
        if (warns.length) {
            liveWarn.classList.remove('d-none');
            liveWarn.textContent = warns.join(' ');
        } else {
            liveWarn.classList.add('d-none');
            liveWarn.textContent = '';
        }
    }
    form.querySelectorAll('[data-theme-picker]').forEach(function (picker) {
        picker.addEventListener('input', function () {
            var text = form.querySelector('[data-theme-text="' + picker.id + '"]');
            if (text) text.value = picker.value;
            paint();
        });
    });
    form.querySelectorAll('[data-theme-text]').forEach(function (text) {
        text.addEventListener('input', function () {
            var value = text.value.trim();
            if (!hexOk(value)) return;
            var picker = document.getElementById(text.getAttribute('data-theme-text'));
            if (picker) picker.value = value;
            paint();
        });
    });
    form.addEventListener('submit', function (event) {
        if (event.submitter && event.submitter.name === 'kembalikan') return;
        var bad = [];
        form.querySelectorAll('[data-theme-text]').forEach(function (text) {
            if (!hexOk(text.value.trim())) bad.push(text.value);
        });
        if (bad.length) {
            event.preventDefault();
            liveWarn.classList.remove('d-none');
            liveWarn.textContent = 'Warna harus kode #RRGGBB.';
        }
    });
    paint();
})();
</script>
<?php admin_footer(); ?>
