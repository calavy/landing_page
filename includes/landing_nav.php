<?php
declare(strict_types=1);
/** @var array<string, mixed> $s */
/** @var list<array<string, mixed>> $nav */
/** @var string $siteName */
/** @var string $siteLogo */
/** @var bool $landingHome */
$landingHome = $landingHome ?? true;
$logoSize = max(32, min(120, (int) ($s['navbar_logo_size'] ?? 58)));
$brandHref = $landingHome ? '#beranda' : 'index.php#beranda';
$navbarPretitle = trim((string) ($s['navbar_pretitle'] ?? 'Pondok Pesantren Putra Putri'));
?>
<nav class="navbar navbar-expand-lg navbar-dark navbar-landing fixed-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e($brandHref) ?>">
            <img src="<?= e($siteLogo) ?>" alt="Logo <?= e($siteName) ?>" class="navbar-logo" width="<?= $logoSize ?>" height="<?= $logoSize ?>">
            <span class="navbar-brand-stack">
                <?php if ($navbarPretitle !== ''): ?>
                <span class="navbar-brand-pretitle"><?= e($navbarPretitle) ?></span>
                <?php endif; ?>
                <span class="navbar-brand-text"><?= e($siteName) ?></span>
            </span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto navbar-nav-center">
                <?php foreach ($nav as $item): ?>
                <?php
                    $href = (string) $item['url_hash'];
                    if (!$landingHome && str_starts_with($href, '#')) {
                        $href = 'index.php' . $href;
                    }
                ?>
                <li class="nav-item">
                    <a class="nav-link nav-link-landing" href="<?= e($href) ?>"><?= e($item['label']) ?></a>
                </li>
                <?php endforeach; ?>
            </ul>
            <div class="d-flex align-items-center gap-2 flex-wrap justify-content-center">
                <a href="<?= e($s['portal_url'] ?? '#') ?>" class="btn-portal" target="_blank" rel="noopener">
                    <i class="bi bi-box-arrow-in-right me-1"></i><?= e($s['portal_button_text'] ?? 'Portal Masuk') ?>
                </a>
                <a href="pendaftaran.php" class="btn btn-cta-gold btn-sm">
                    <?= e($s['psb_button_text'] ?? 'Daftar Santri Baru (PSB)') ?>
                </a>
            </div>
        </div>
    </div>
</nav>
