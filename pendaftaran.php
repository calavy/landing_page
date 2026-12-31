<?php
declare(strict_types=1);

define('BASE_PATH', __DIR__);

if (!file_exists(BASE_PATH . '/config/database.php')) {
    die('Konfigurasi belum ada. Jalankan <a href="install.php">install.php</a> terlebih dahulu.');
}

require_once BASE_PATH . '/includes/bootstrap.php';

try {
    $s = psb_apply_whatsapp_settings(content()->getSettings());
    $galleryPenerimaan = content()->getGalleryPenerimaan();
} catch (Throwable $e) {
    die('Database belum terpasang. <a href="install.php">Klik di sini untuk instalasi</a>.');
}

$siteName = $s['site_name'] ?? 'A.P.I Nailul Muna';
$siteLogo = asset_url($s['site_logo'] ?? '', 'assets/images/logo-nme.png');
$visiText = trim((string) ($s['visi_text'] ?? ''));
if ($visiText === '') {
    $visiText = trim((string) ($s['muassis_vision'] ?? ''));
}
$misiText = trim((string) ($s['misi_text'] ?? ''));
if ($misiText === '') {
    $misiText = 'Mendidik santri yang tafaqquh fiddin, berakhlakul karimah, mandiri, dan melek teknologi melalui kurikulum diniyah, tahfidz, dan pembiasaan adab pesantren.';
}

$psbGaleriSlide = [
    ['src' => 'images/ngaji.jpg', 'alt' => 'Kegiatan ngaji'],
    ['src' => 'images/kelas.jpg', 'alt' => 'Kegiatan kelas'],
    ['src' => 'images/lab.jpg', 'alt' => 'Lab komputer'],
    ['src' => 'images/asrama.jpg', 'alt' => 'Asrama santri'],
    ['src' => 'images/acara.jpg', 'alt' => 'Acara pondok'],
];
foreach ($galleryPenerimaan as $g) {
    $src = asset_url((string) ($g['image_path'] ?? ''));
    if ($src === '') {
        continue;
    }
    $psbGaleriSlide[] = [
        'src' => $src,
        'alt' => trim((string) ($g['title'] ?? '')) !== '' ? (string) $g['title'] : 'Foto galeri',
    ];
}

$psbEkstraChip = static function (string $item): array {
    $plain = trim($item);
    $detail = '';
    if (preg_match('/^(.*?)\s*\((.+)\)\s*$/u', $plain, $m)) {
        $plain = trim((string) $m[1]);
        $detail = trim((string) $m[2]);
    }
    $keySource = $detail !== '' ? $plain : trim($item);
    $key = function_exists('mb_strtolower') ? mb_strtolower($keySource) : strtolower($keySource);
    if (str_starts_with($key, 'khithobah')) {
        return [
            'label' => 'Khithobah & latihan MC',
            'detail' => $detail !== '' ? $detail : 'Latihan MC, Qiro\'ah, Ro\'is Tahlil, Sambutan-Sambutan, da\'i',
        ];
    }
    if (str_starts_with($key, 'kemasyarakatan') || str_starts_with($key, 'praktik kemasyarakatan')) {
        return [
            'label' => 'Praktik kemasyarakatan',
            'detail' => $detail !== '' ? $detail : 'Mulai dari praktik walimatul hamli sampai Talqin Mayit',
        ];
    }
    return ['label' => trim($item), 'detail' => ''];
};

$psbSaranaIcon = static function (string $item): string {
    $t = function_exists('mb_strtolower') ? mb_strtolower($item) : strtolower($item);
    $icons = [
        'masjid' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.2c2.1 1.8 3.4 3.6 3.4 5.4A3.4 3.4 0 0 1 12 12a3.4 3.4 0 0 1-3.4-3.4c0-1.8 1.3-3.6 3.4-5.4Z"/><path d="M4 21V11.8L12 8.4l8 3.4V21"/><path d="M9.2 21v-5.2h5.6V21"/></svg>',
        'musholla' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.2c2.1 1.8 3.4 3.6 3.4 5.4A3.4 3.4 0 0 1 12 12a3.4 3.4 0 0 1-3.4-3.4c0-1.8 1.3-3.6 3.4-5.4Z"/><path d="M4 21V11.8L12 8.4l8 3.4V21"/><path d="M9.2 21v-5.2h5.6V21"/></svg>',
        'pustaka' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4.5h6.5A2.5 2.5 0 0 1 14 7v13H7.5A2.5 2.5 0 0 0 5 22.5V4.5Z"/><path d="M19 4.5h-6.5A2.5 2.5 0 0 0 10 7v13h6.5A2.5 2.5 0 0 1 19 22.5V4.5Z"/></svg>',
        'komputer' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>',
        'laboratorium' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>',
        'asrama' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11.5 12 4l9 7.5"/><path d="M6 10.5V20h12v-9.5"/><path d="M10 20v-5h4v5"/></svg>',
        'tahfidz' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4h9a2 2 0 0 1 2 2v14H8a2 2 0 0 0-2 2V6a2 2 0 0 1 2-2Z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>',
        'lapangan' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M12 5v14M3 12h18"/><circle cx="12" cy="12" r="2.2"/></svg>',
        'olahraga' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M12 5v14M3 12h18"/><circle cx="12" cy="12" r="2.2"/></svg>',
    ];
    foreach ($icons as $key => $svg) {
        if (str_contains($t, $key)) {
            return $svg;
        }
    }
    return '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M8 12h8M12 8v8"/></svg>';
};

$judul = 'Penerimaan Santri Baru';
require BASE_PATH . '/includes/header-psb.php';
?>
<script>document.documentElement.classList.add('psb-js');</script>
<section class="psb-section psb-reveal" id="keunggulan">
    <h1>Kenapa mondok di sini?</h1>
    <div class="psb-grid-3">
        <article class="psb-card psb-feature">
            <h2>Ngaji Kitab</h2>
            <p>Belajar kitab kuning bertahap bersama para ustadz.</p>
        </article>
        <article class="psb-card psb-feature">
            <h2>Pendidikan Formal</h2>
            <p>Program PKPPS jenjang Wustho dan Ulya.</p>
        </article>
        <article class="psb-card psb-feature">
            <h2>Melek Digital</h2>
            <p>Pengenalan komputer dengan penggunaan yang terarah.</p>
        </article>
    </div>
</section>

<section class="psb-section psb-reveal" id="galeri-kegiatan">
    <h1 id="galeri">Galeri Kegiatan</h1>
    <div class="psb-kegiatan">
        <div class="psb-kegiatan-track">
            <div class="psb-kegiatan-group">
                <?php foreach ($psbGaleriSlide as $slide): ?>
                <img src="<?= e($slide['src']) ?>" alt="<?= e($slide['alt']) ?>" width="300" height="280">
                <?php endforeach; ?>
            </div>
            <div class="psb-kegiatan-group psb-kegiatan-clone" aria-hidden="true">
                <?php foreach ($psbGaleriSlide as $slide): ?>
                <img src="<?= e($slide['src']) ?>" alt="" width="300" height="280">
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<section class="psb-section psb-reveal" id="alur">
    <h1>Alur pendaftaran</h1>
    <div class="psb-steps">
        <article class="psb-step psb-card">
            <span class="psb-step-num">01</span>
            <h2><a href="formulir.php">Isi formulir</a></h2>
        </article>
        <article class="psb-step psb-card">
            <span class="psb-step-num">02</span>
            <h2>Kirim berkas</h2>
        </article>
        <article class="psb-step psb-card">
            <span class="psb-step-num">03</span>
            <h2>Tes dan wawancara</h2>
        </article>
        <article class="psb-step psb-card">
            <span class="psb-step-num">04</span>
            <h2>Daftar ulang</h2>
        </article>
    </div>
</section>

<section class="psb-cta-banner psb-reveal">
    <div>
        <h2>Pendaftaran dibuka</h2>
        <p>Isi formulir pendaftaran secara online atau hubungi panitia lewat WhatsApp.</p>
    </div>
    <div class="psb-cta-banner-actions">
        <a class="psb-btn psb-btn-gold" href="formulir.php">Isi Formulir</a>
        <a class="psb-btn psb-btn-green" href="biaya.php"><?= e(psb_val($s, 'psb_cta_biaya_btn')) ?></a>
        <?php if (!empty($s['footer_whatsapp'])): ?>
        <a class="psb-btn psb-btn-green" href="<?= e($s['footer_whatsapp']) ?>" target="_blank" rel="noopener">Chat WhatsApp <?= e($s['footer_phone'] ?? '') ?></a>
        <?php endif; ?>
    </div>
</section>

<section class="psb-section psb-reveal">
<p class="psb-kicker" id="program"><?= e(psb_val($s, 'psb_program_kicker')) ?></p>
<h1><?= e(psb_val($s, 'psb_program_title')) ?></h1>
<div class="psb-grid-2 psb-grid-program">
    <div class="psb-card">
        <h2><?= e(preg_replace('/^\d+\.\s*/u', '', psb_val($s, 'psb_kajian_title')) ?? psb_val($s, 'psb_kajian_title')) ?></h2>
        <ul class="psb-chips">
            <?php foreach (psb_lines($s, 'psb_kajian_items') as $item): ?>
            <li><?= e($item) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div>
        <div class="psb-card">
            <h2><?= e(preg_replace('/^\d+\.\s*/u', '', psb_val($s, 'psb_ekstra_title')) ?? psb_val($s, 'psb_ekstra_title')) ?></h2>
            <ul class="psb-chips">
                <?php
                $ekstraDetails = [];
                foreach (psb_lines($s, 'psb_ekstra_items') as $item):
                    $chip = $psbEkstraChip($item);
                    if ($chip['detail'] !== '') {
                        $ekstraDetails[] = $chip['label'] . ': ' . $chip['detail'];
                    }
                ?>
                <li><?= e($chip['label']) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php if ($ekstraDetails !== []): ?>
        <p class="psb-program-detail"><?= nl2br(e(implode("\n", $ekstraDetails))) ?></p>
        <?php endif; ?>
    </div>
</div>
</section>

<section class="psb-section psb-section-sarana psb-reveal">
<p class="psb-kicker" id="fasilitas"><?= e(psb_val($s, 'psb_sarana_kicker')) ?></p>
<h1><?= e(psb_val($s, 'psb_sarana_title')) ?></h1>
<div class="psb-sarana-grid">
    <?php foreach (psb_lines($s, 'psb_sarana_items') as $item): ?>
    <article class="psb-sarana-card">
        <span class="psb-sarana-icon"><?= $psbSaranaIcon($item) ?></span>
        <h2><?= e($item) ?></h2>
    </article>
    <?php endforeach; ?>
</div>
</section>

<section class="psb-section psb-reveal">
<p class="psb-kicker" id="visi-misi"><?= e(psb_val($s, 'psb_visi_kicker')) ?></p>
<h1><?= e(psb_val($s, 'psb_visi_title')) ?></h1>
<div class="psb-grid-2">
    <div class="psb-card">
        <h2>Visi</h2>
        <p><?= nl2br(e($visiText)) ?></p>
    </div>
    <div class="psb-card">
        <h2>Misi</h2>
        <p><?= nl2br(e($misiText)) ?></p>
    </div>
</div>
</section>

<?php if (maps_locations($s) !== []): ?>
<section class="psb-section psb-reveal" id="lokasi">
    <p class="psb-kicker"><?= e(psb_val($s, 'psb_kontak_kicker')) ?></p>
    <h1><?= e(psb_val($s, 'psb_kontak_title')) ?></h1>
    <?php if (trim((string) ($s['footer_address'] ?? '')) !== ''): ?>
    <p class="psb-lokasi-alamat"><?= e((string) $s['footer_address']) ?></p>
    <?php endif; ?>
    <?php
    $mapsClass = 'maps-grid maps-grid-psb';
    require BASE_PATH . '/includes/maps_cards.php';
    ?>
</section>
<?php endif; ?>

<script>
(function () {
    var items = document.querySelectorAll('.psb-reveal');
    if (!items.length) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        items.forEach(function (el) { el.classList.add('is-in'); });
        return;
    }
    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-in');
                io.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });
    items.forEach(function (el) { io.observe(el); });
})();
(function () {
    var visual = document.querySelector('[data-hero-rotate]');
    if (!visual) return;
    var photos = visual.querySelectorAll('img');
    if (photos.length < 2) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var index = 0;
    setInterval(function () {
        photos[index].classList.remove('is-active');
        index = (index + 1) % photos.length;
        photos[index].classList.add('is-active');
    }, 5000);
})();
(function () {
    var root = document.querySelector('[data-hero-bg]');
    if (!root) return;
    var slides = root.querySelectorAll('img');
    if (slides.length < 2) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var index = 0;
    var wait = parseInt(root.getAttribute('data-hero-interval') || '6000', 10);
    if (!wait || wait < 4000) wait = 4000;
    if (wait > 10000) wait = 10000;
    setInterval(function () {
        slides[index].classList.remove('is-active');
        index = (index + 1) % slides.length;
        slides[index].classList.add('is-active');
    }, wait);
})();
</script>
<?php
require BASE_PATH . '/includes/footer.php';
