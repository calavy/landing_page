<?php
declare(strict_types=1);

define('BASE_PATH', __DIR__);

if (!file_exists(BASE_PATH . '/config/database.php')) {
    die('Konfigurasi belum ada. Jalankan <a href="install.php">install.php</a> terlebih dahulu.');
}

require_once BASE_PATH . '/includes/bootstrap.php';
require_once BASE_PATH . '/includes/penerimaan_layout.php';

try {
    $s = content()->getSettings();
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

penerimaan_buka('Penerimaan Santri Baru', $s, $siteName, $siteLogo);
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
    <h1>Galeri Kegiatan</h1>
    <div class="psb-kegiatan">
        <div class="psb-kegiatan-track">
            <img src="images/ngaji.jpg" alt="Kegiatan ngaji" width="300" height="225">
            <img src="images/kelas.jpg" alt="Kegiatan kelas" width="300" height="225">
            <img src="images/lab.jpg" alt="Lab komputer" width="300" height="225">
            <img src="images/asrama.jpg" alt="Asrama santri" width="300" height="225">
            <img src="images/acara.jpg" alt="Acara pondok" width="300" height="225">
        </div>
    </div>
</section>

<section class="psb-section psb-reveal" id="alur">
    <h1>Alur pendaftaran</h1>
    <div class="psb-steps">
        <article class="psb-step">
            <span class="psb-step-num">01</span>
            <h2><a href="formulir.php">Isi formulir</a></h2>
        </article>
        <article class="psb-step">
            <span class="psb-step-num">02</span>
            <h2>Kirim berkas</h2>
        </article>
        <article class="psb-step">
            <span class="psb-step-num">03</span>
            <h2>Tes dan wawancara</h2>
        </article>
        <article class="psb-step">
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
        <a class="psb-btn psb-btn-navy" href="formulir.php">Isi Formulir</a>
        <?php if (!empty($s['footer_whatsapp'])): ?>
        <a class="psb-btn psb-btn-navy" href="<?= e($s['footer_whatsapp']) ?>" target="_blank" rel="noopener">Chat WhatsApp <?= e($s['footer_phone'] ?? '') ?></a>
        <?php endif; ?>
    </div>
</section>

<section class="psb-section psb-reveal">
<p class="psb-kicker" id="program"><?= e(psb_val($s, 'psb_program_kicker')) ?></p>
<h1><?= e(psb_val($s, 'psb_program_title')) ?></h1>
<div class="psb-grid-2">
    <div class="psb-card">
        <h2><?= e(psb_val($s, 'psb_kajian_title')) ?></h2>
        <ul class="psb-chips">
            <?php foreach (psb_lines($s, 'psb_kajian_items') as $item): ?>
            <li><?= e($item) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="psb-card">
        <h2><?= e(psb_val($s, 'psb_ekstra_title')) ?></h2>
        <ul class="psb-chips">
            <?php foreach (psb_lines($s, 'psb_ekstra_items') as $item): ?>
            <li><?= e($item) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
</section>

<section class="psb-section psb-reveal">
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
<p class="psb-kicker" id="galeri"><?= e(psb_val($s, 'psb_galeri_kicker')) ?></p>
<h1><?= e(psb_val($s, 'psb_galeri_title')) ?></h1>
<p><?= e(psb_val($s, 'psb_galeri_lead')) ?></p>
<?php if (!empty($galleryPenerimaan)): ?>
<div class="psb-galeri">
    <?php foreach ($galleryPenerimaan as $g): ?>
    <figure>
        <img src="<?= e(asset_url($g['image_path'])) ?>" alt="<?= e($g['title']) ?>" loading="lazy">
        <figcaption><?= e($g['title']) ?></figcaption>
    </figure>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="psb-card">
    <p><?= e(psb_val($s, 'psb_galeri_empty')) ?></p>
</div>
<?php endif; ?>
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

<section class="psb-section psb-reveal">
<p class="psb-kicker" id="kontak"><?= e(psb_val($s, 'psb_kontak_kicker')) ?></p>
<h1><?= e(psb_val($s, 'psb_kontak_title')) ?></h1>
<div class="psb-card">
    <p><?= e($s['footer_address'] ?? '') ?></p>
    <p>
        <a href="tel:<?= e(preg_replace('/\s+/', '', $s['footer_phone'] ?? '')) ?>"><?= e($s['footer_phone'] ?? '') ?></a><br>
        <a href="mailto:<?= e($s['footer_email'] ?? '') ?>"><?= e($s['footer_email'] ?? '') ?></a><br>
        <a href="biaya.php"><?= e(psb_val($s, 'psb_cta_biaya_btn')) ?></a>
    </p>
    <div class="psb-sosial">
        <?php if (!empty($s['footer_whatsapp'])): ?>
        <a href="<?= e($s['footer_whatsapp']) ?>" target="_blank" rel="noopener" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
        <?php endif; ?>
        <?php if (!empty($s['footer_facebook'])): ?>
        <a href="<?= e($s['footer_facebook']) ?>" target="_blank" rel="noopener" title="Facebook"><i class="bi bi-facebook"></i></a>
        <?php endif; ?>
        <?php if (!empty($s['footer_instagram'])): ?>
        <a href="<?= e($s['footer_instagram']) ?>" target="_blank" rel="noopener" title="Instagram"><i class="bi bi-instagram"></i></a>
        <?php endif; ?>
        <?php if (!empty($s['footer_youtube'])): ?>
        <a href="<?= e($s['footer_youtube']) ?>" target="_blank" rel="noopener" title="YouTube"><i class="bi bi-youtube"></i></a>
        <?php endif; ?>
    </div>
</div>
</section>
<?php if (!empty($s['footer_whatsapp'])): ?>
<a class="psb-wa-float" href="<?= e($s['footer_whatsapp']) ?>" target="_blank" rel="noopener" aria-label="Chat WhatsApp">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 3.1A8.9 8.9 0 0 0 3.2 12c0 1.57.41 3.1 1.2 4.45L3 21l4.7-1.23A8.9 8.9 0 0 0 12.04 21 8.9 8.9 0 0 0 21 12.05 8.9 8.9 0 0 0 12.04 3.1Zm5.17 12.64c-.22.62-1.28 1.18-1.78 1.22-.46.04-.82.2-2.76-.58-2.34-.94-3.84-3.3-3.96-3.45-.11-.16-1-1.33-1-2.54s.63-1.8.86-2.05c.22-.24.48-.3.64-.3h.46c.15 0 .35-.06.54.41.22.54.74 1.86.8 2 .07.14.11.3.02.48-.09.18-.13.3-.26.46-.13.16-.27.35-.39.47-.13.13-.26.27-.11.52.15.24.66 1.09 1.42 1.76 1 .88 1.82 1.16 2.08 1.29.26.13.41.11.56-.07.16-.18.66-.77.84-1.03.18-.26.35-.22.59-.13.24.09 1.52.72 1.78.85.26.13.43.2.5.3.06.11.06.64-.16 1.26Z"/></svg>
</a>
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
    var photos = visual.querySelectorAll('img[data-hero-label]');
    var caption = visual.querySelector('[data-hero-caption]');
    if (photos.length < 2) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var index = 0;
    setInterval(function () {
        photos[index].classList.remove('is-active');
        index = (index + 1) % photos.length;
        photos[index].classList.add('is-active');
        if (caption) caption.textContent = photos[index].getAttribute('data-hero-label') || '';
    }, 5000);
})();
</script>
<?php
penerimaan_tutup();
