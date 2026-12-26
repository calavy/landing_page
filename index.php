<?php
declare(strict_types=1);

define('BASE_PATH', __DIR__);

if (!file_exists(BASE_PATH . '/config/database.php')) {
    die('Konfigurasi belum ada. Jalankan <a href="install.php">install.php</a> terlebih dahulu.');
}

require_once BASE_PATH . '/includes/bootstrap.php';

try {
    $s = content()->getSettings();
    $nav = content()->getNavItems();
    $programs = content()->getPrograms();
    $stats = content()->getStats();
    $testimonials = content()->getTestimonials();
    $galleryPrestasi = content()->getGallery('prestasi');
    $galleryDaily = content()->getGallery('daily');
    $gallerySantri = array_merge($galleryPrestasi, $galleryDaily);
    $galleryFasilitas = content()->getGallery('fasilitas');
    $articles = content()->getArticles(3);
    $footerLinks = content()->getFooterLinks();
    $appButtons = content()->getLandingAppButtons();
} catch (Throwable $e) {
    die('Database belum terpasang. <a href="install.php">Klik di sini untuk instalasi</a>.');
}

$siteName = $s['site_name'] ?? 'A.P.I Nailul Muna';
$siteLogo = asset_url($s['site_logo'] ?? '', 'assets/images/logo-nme.png');
$siteTagline = $s['site_tagline'] ?? '';
$heroBg = asset_url($s['hero_bg_image'] ?? '', 'https://images.unsplash.com/photo-1564760055775-d63b17a55c44?auto=format&fit=crop&w=1920&q=80');
$muassisImg = asset_url($s['muassis_image'] ?? '', 'https://images.unsplash.com/photo-1585032226651-759b368d7246?auto=format&fit=crop&w=800&q=80');
$aboutImg = asset_url($s['about_image'] ?? '', '');
$aboutText = trim((string) ($s['about_text'] ?? ''));
if ($aboutText === '') {
    $aboutText = 'Asrama Pelajar Islam (A.P.I) Nailul Muna Gondosuli Muntilan adalah pondok pesantren putra putri yang memadukan tradisi kajian kitab kuning, tahfidzul Qur\'an, dan pembinaan akhlak dengan pembekalan keterampilan di era digital.';
}
$visiText = trim((string) ($s['visi_text'] ?? ''));
if ($visiText === '') {
    $visiText = trim((string) ($s['muassis_vision'] ?? ''));
}
$misiText = trim((string) ($s['misi_text'] ?? ''));
if ($misiText === '') {
    $misiText = 'Mendidik santri yang tafaqquh fiddin, berakhlakul karimah, mandiri, dan melek teknologi melalui kurikulum diniyah, tahfidz, dan pembiasaan adab pesantren.';
}
$misiItems = array_values(array_filter(array_map('trim', preg_split('/\R/', $misiText))));

function statCounterValue(string $text): array
{
    if (preg_match('/^(\d+)\+?$/', $text, $m)) {
        return [(int) $m[1], strpos($text, '+') !== false ? '+' : ''];
    }
    return [0, $text];
}

$judul = $siteName . ' | Pondok Pesantren Salafiyah';
$pageTitle = $judul;
$pageDescription = $siteName . ' — ' . (string) ($s['hero_tagline'] ?? '');
$landingHome = true;
require BASE_PATH . '/includes/header-beranda.php';
?>

<!-- ========== HERO ========== -->
<section class="hero-section" id="beranda" style="background-image: url('<?= e($heroBg) ?>');">
    <div class="hero-overlay"></div>
    <div class="container hero-content">
        <div class="row">
            <div class="col-lg-10">
                <?php if ($siteTagline): ?>
                <span class="hero-badge"><i class="bi bi-moon-stars me-1"></i><?= e($siteTagline) ?></span>
                <?php endif; ?>
                <h1 class="hero-tagline"><?= e($s['hero_tagline'] ?? '') ?></h1>
                <a href="<?= e($s['hero_cta_link'] ?? '#profil') ?>" class="btn btn-hero-cta">
                    <?= e($s['hero_cta_text'] ?? 'Mulai Penjelajahan') ?>
                    <i class="bi bi-arrow-down-circle ms-2"></i>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- ========== SEKILAS TENTANG ========== -->
<section class="section-padding section-bg-white" id="profil">
    <div class="container">
        <div class="section-header">
            <p class="section-subtitle"><?= e($s['about_subtitle'] ?? 'Sekilas Tentang') ?></p>
            <h2 class="section-title"><?= e($s['about_title'] ?? $siteName) ?></h2>
        </div>
        <div class="row align-items-center g-5">
            <div class="<?= $aboutImg !== '' ? 'col-lg-7' : 'col-lg-10 mx-auto text-center' ?>">
                <p class="about-text"><?= nl2br(e($aboutText)) ?></p>
            </div>
            <?php if ($aboutImg !== ''): ?>
            <div class="col-lg-5">
                <img src="<?= e($aboutImg) ?>" alt="<?= e($s['about_title'] ?? $siteName) ?>" class="about-image img-fluid" loading="lazy">
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ========== VISI & MISI ========== -->
<section class="section-padding section-bg-mint" id="visi-misi">
    <div class="container">
        <div class="section-header">
            <p class="section-subtitle"><?= e($s['visimisi_subtitle'] ?? 'Arah & Tujuan') ?></p>
            <h2 class="section-title"><?= e($s['visimisi_title'] ?? 'Visi & Misi') ?></h2>
        </div>
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="visimisi-card card-wasiat h-100">
                    <div class="visimisi-icon"><i class="bi bi-eye"></i></div>
                    <h3 class="visimisi-heading">Visi</h3>
                    <p class="visimisi-visi mb-0"><?= nl2br(e($visiText)) ?></p>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="visimisi-card card-galeri-putih h-100">
                    <div class="visimisi-icon"><i class="bi bi-flag"></i></div>
                    <h3 class="visimisi-heading">Misi</h3>
                    <?php if (count($misiItems) > 1): ?>
                    <ol class="visimisi-list mb-0">
                        <?php foreach ($misiItems as $item): ?>
                        <li><?= e($item) ?></li>
                        <?php endforeach; ?>
                    </ol>
                    <?php else: ?>
                    <p class="mb-0"><?= e($misiItems[0] ?? '') ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ========== MUASSIS ========== -->
<section class="section-padding section-bg-white" id="muassis">
    <div class="container">
        <div class="section-header">
            <p class="section-subtitle"><?= e($s['section_muassis_subtitle'] ?? 'The Roots & Legacy') ?></p>
            <h2 class="section-title"><?= e($s['section_muassis_title'] ?? 'Jejak Langkah Muassis') ?></h2>
        </div>
        <div class="row align-items-center g-5">
            <div class="col-lg-5">
                <div class="muassis-photo-wrap">
                    <img src="<?= e($muassisImg) ?>" alt="<?= e($s['muassis_name'] ?? 'Muassis') ?>" class="muassis-photo img-fluid">
                </div>
            </div>
            <div class="col-lg-7">
                <span class="badge badge-muassis mb-2"><?= e($s['muassis_title'] ?? 'Muassis & Pengasuh') ?></span>
                <h3 class="muassis-name mb-3"><?= e($s['muassis_name'] ?? '') ?></h3>
                <p class="text-muted lh-lg"><?= nl2br(e($s['muassis_bio'] ?? '')) ?></p>
                <div class="muassis-info">
                <?php if (!empty($s['muassis_sanad'])): ?>
                <p class="mb-2"><strong><i class="bi bi-mortarboard me-2"></i>Sanad Keilmuan:</strong> <?= e($s['muassis_sanad']) ?></p>
                <?php endif; ?>
                <?php if (!empty($s['muassis_vision'])): ?>
                <p class="mb-0"><strong><i class="bi bi-stars me-2"></i>Cita-cita Awal:</strong> <?= e($s['muassis_vision']) ?></p>
                <?php endif; ?>
                </div>
            </div>
        </div>
        <?php if (!empty($s['muassis_quote'])): ?>
        <blockquote class="muassis-quote card-wasiat">
            <p>&ldquo;<?= e($s['muassis_quote']) ?>&rdquo;</p>
            <cite>— <?= e($s['muassis_name'] ?? 'Muassis') ?></cite>
        </blockquote>
        <?php endif; ?>
    </div>
</section>

<!-- ========== WAJAH SANTRI & PRESTASI ========== -->
<section class="section-padding section-bg-mint" id="alumni">
    <div class="container">
        <div class="section-header">
            <p class="section-subtitle"><?= e($s['section_stories_subtitle'] ?? 'The Success Stories') ?></p>
            <h2 class="section-title"><?= e($s['section_stories_title'] ?? 'Wajah Santri & Prestasi') ?></h2>
        </div>

        <p class="gallery-label text-center"><i class="bi bi-images"></i> Galeri Santri</p>
        <div class="gallery-fasilitas">
            <?php foreach ($gallerySantri as $g): ?>
            <figure class="gallery-fasilitas-item card-galeri-testimoni">
                <img src="<?= e(asset_url($g['image_path'])) ?>" alt="<?= e($g['title']) ?>" loading="lazy">
                <figcaption><?= e($g['title']) ?></figcaption>
            </figure>
            <?php endforeach; ?>
        </div>

        <div class="row justify-content-center mt-5">
            <div class="col-lg-8">
                <p class="gallery-label text-center"><i class="bi bi-chat-quote"></i> Testimoni Santri</p>
                <div id="testimonialCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="5000">
                    <div class="carousel-inner">
                        <?php foreach ($testimonials as $i => $t): ?>
                        <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                            <div class="testimonial-card">
                                <div class="quote-icon mb-3">&ldquo;</div>
                                <p class="mb-4"><?= e($t['quote_text']) ?></p>
                                <div class="d-flex align-items-center gap-3">
                                    <?php if (!empty($t['avatar'])): ?>
                                    <img src="<?= e(asset_url($t['avatar'])) ?>" alt="" class="testimonial-avatar">
                                    <?php else: ?>
                                    <div class="testimonial-avatar d-flex align-items-center justify-content-center bg-success text-white fw-bold">
                                        <?= e(mb_substr($t['name'], 0, 1)) ?>
                                    </div>
                                    <?php endif; ?>
                                    <div>
                                        <strong class="d-block testimonial-name"><?= e($t['name']) ?></strong>
                                        <small class="text-muted"><?= e($t['role_label']) ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ========== PROGRAM UNGGULAN ========== -->
<section class="section-padding section-bg-cream" id="program">
    <div class="container">
        <div class="section-header">
            <p class="section-subtitle"><?= e($s['section_programs_subtitle'] ?? '') ?></p>
            <h2 class="section-title"><?= e($s['section_programs_title'] ?? 'Program Unggulan') ?></h2>
        </div>
        <div class="row g-4">
            <?php foreach ($programs as $p): ?>
            <div class="col-md-4">
                <div class="program-card card-wasiat">
                    <div class="program-icon">
                        <i class="bi <?= e($p['icon_class']) ?>"></i>
                    </div>
                    <h5><?= e($p['title']) ?></h5>
                    <p class="text-muted mb-0 small"><?= e($p['description']) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ========== FASILITAS (anchor dari menu) ========== -->
<section class="section-padding section-bg-white" id="fasilitas">
    <div class="container">
        <div class="section-header">
            <p class="section-subtitle"><?= e($s['section_fasilitas_subtitle'] ?? 'Fasilitas Pesantren') ?></p>
            <h2 class="section-title mb-3"><?= e($s['section_fasilitas_title'] ?? 'Sarana Pendukung Pendidikan') ?></h2>
            <?php if (!empty($s['fasilitas_text'])): ?>
            <p class="text-muted col-lg-8 mx-auto"><?= e($s['fasilitas_text']) ?></p>
            <?php endif; ?>
        </div>
        <?php if (!empty($galleryFasilitas)): ?>
        <p class="gallery-label text-center"><i class="bi bi-building"></i>Galeri Fasilitas</p>
        <div class="gallery-fasilitas">
            <?php foreach ($galleryFasilitas as $g): ?>
            <figure class="gallery-fasilitas-item card-galeri-testimoni">
                <img src="<?= e(asset_url($g['image_path'])) ?>" alt="<?= e($g['title']) ?>" loading="lazy">
                <figcaption><?= e($g['title']) ?></figcaption>
            </figure>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ========== ANGKA BICARA ========== -->
<section class="stats-section" id="statistik">
    <div class="container">
        <div class="section-header mb-4">
            <p class="section-subtitle">Statistik</p>
            <h2 class="section-title text-white"><?= e($s['section_stats_title'] ?? 'Angka Bicara') ?></h2>
        </div>
        <div class="row text-center g-4">
            <?php foreach ($stats as $st): ?>
            <?php [$num, $suffix] = statCounterValue($st['value_text']); ?>
            <div class="col-6 col-lg-3 stat-item">
                <?php if ($num > 0): ?>
                <h3 data-counter="<?= $num ?>" data-suffix="<?= e($suffix) ?>">0<?= e($suffix) ?></h3>
                <?php else: ?>
                <h3><?= e($st['value_text']) ?></h3>
                <?php endif; ?>
                <p><?= e($st['label']) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ========== BLOG & TAUSIYAH ========== -->
<section class="section-padding section-bg-mint" id="berita">
    <div class="container">
        <div class="section-header">
            <p class="section-subtitle"><?= e($s['section_blog_subtitle'] ?? '') ?></p>
            <h2 class="section-title"><?= e($s['section_blog_title'] ?? 'Blog Tausiyah & Berita') ?></h2>
        </div>
        <div class="row g-4">
            <?php foreach ($articles as $art): ?>
            <div class="col-md-4">
                <div class="card blog-card card-wasiat">
                    <img src="<?= e(asset_url($art['image_path'] ?? '', 'https://via.placeholder.com/800x400?text=Artikel')) ?>" class="card-img-top" alt="<?= e($art['title']) ?>">
                    <div class="card-body">
                        <span class="badge blog-badge <?= $art['category'] === 'tausiyah' ? 'badge-tausiyah' : 'badge-berita' ?> mb-2">
                            <?= $art['category'] === 'tausiyah' ? 'Tausiyah Masyayikh' : 'Berita Kegiatan' ?>
                        </span>
                        <h5 class="card-title fw-bold"><?= e($art['title']) ?></h5>
                        <p class="card-text text-muted small"><?= e($art['excerpt']) ?></p>
                        <?php if (!empty($art['published_at'])): ?>
                        <small class="text-muted"><i class="bi bi-calendar3 me-1"></i><?= date('d M Y', strtotime($art['published_at'])) ?></small>
                        <?php endif; ?>
                        <a href="<?= e($art['link_url'] ?: '#') ?>" class="stretched-link"></a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if (!empty($appButtons)): ?>
<!-- ========== LAYANAN DIGITAL ========== -->
<section class="section-padding section-bg-cream" id="layanan-digital">
    <div class="container">
        <div class="section-header">
            <p class="section-subtitle"><?= e($s['section_apps_subtitle'] ?? 'Akses cepat ke aplikasi pesantren') ?></p>
            <h2 class="section-title"><?= e($s['section_apps_title'] ?? 'Layanan Digital') ?></h2>
        </div>
        <div class="row g-4 justify-content-center">
            <?php foreach ($appButtons as $app): ?>
            <div class="col-md-6 col-lg-5">
                <div class="app-card h-100">
                    <div class="app-card-icon"><i class="bi <?= e($app['icon']) ?>"></i></div>
                    <h3 class="app-card-title"><?= e($app['label']) ?></h3>
                    <p class="app-card-desc"><?= e($app['desc']) ?></p>
                    <a href="<?= e(public_url($app['url'])) ?>" class="btn btn-cta-gold app-card-btn">
                        Buka <?= e($app['label']) ?>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require BASE_PATH . '/includes/landing_footer.php'; ?>
