<?php
declare(strict_types=1);
/** @var array<string, mixed> $s */
/** @var list<array<string, mixed>> $footerLinks */
$appButtons = $appButtons ?? content()->getLandingAppButtons();
?>
<footer class="footer-landing">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-6">
                <h5><i class="bi bi-geo-alt me-2"></i>Kontak & Alamat</h5>
                <p class="mb-2"><i class="bi bi-pin-map me-2"></i><?= e($s['footer_address'] ?? '') ?></p>
                <p class="mb-2"><i class="bi bi-telephone me-2"></i><a href="tel:<?= e(preg_replace('/\s+/', '', $s['footer_phone'] ?? '')) ?>"><?= e($s['footer_phone'] ?? '') ?></a></p>
                <p class="mb-3"><i class="bi bi-envelope me-2"></i><a href="mailto:<?= e($s['footer_email'] ?? '') ?>"><?= e($s['footer_email'] ?? '') ?></a></p>
                <?php
                $mapsClass = 'maps-grid maps-grid-footer';
                require BASE_PATH . '/includes/maps_cards.php';
                ?>
                <div class="footer-social">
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
            <div class="col-lg-6">
                <h5><i class="bi bi-grid me-2"></i>Akses Sistem</h5>
                <ul class="list-unstyled">
                    <?php foreach ($footerLinks as $link): ?>
                    <li class="mb-2">
                        <a href="<?= e($link['url']) ?>" target="_blank" rel="noopener">
                            <i class="bi bi-chevron-right me-1"></i><?= e($link['label']) ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                    <?php foreach ($appButtons as $app): ?>
                    <li class="mb-2">
                        <a href="<?= e(public_url($app['url'])) ?>" rel="noopener">
                            <i class="bi bi-chevron-right me-1"></i><?= e($app['label']) ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                    <li class="mb-2">
                        <a href="<?= e($s['portal_url'] ?? '#') ?>" target="_blank" rel="noopener">
                            <i class="bi bi-chevron-right me-1"></i><?= e($s['portal_button_text'] ?? 'Portal Masuk') ?>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom text-center">
            <?= e($s['footer_copyright'] ?? '') ?>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js"></script>
</body>
</html>
