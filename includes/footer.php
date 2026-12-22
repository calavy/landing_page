<?php
declare(strict_types=1);

$s = is_array($GLOBALS['psb_layout_settings'] ?? null) ? $GLOBALS['psb_layout_settings'] : [];
$s = psb_apply_whatsapp_settings($s);
$siteName = trim((string) ($s['site_name'] ?? 'A.P.I Nailul Muna'));
$address = trim((string) ($s['footer_address'] ?? ''));
$email = trim((string) ($s['footer_email'] ?? ''));
$phone = psb_whatsapp_phone();
$whatsapp = psb_whatsapp_url();
$page = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$isHome = $page === 'index.php';
$footerLinks = is_array($GLOBALS['psb_layout_footer_links'] ?? null) ? $GLOBALS['psb_layout_footer_links'] : [];
$appButtons = is_array($GLOBALS['psb_layout_app_buttons'] ?? null) ? $GLOBALS['psb_layout_app_buttons'] : [];
?>
<?php if (!$isHome): ?>
</main>
<?php endif; ?>
<footer class="psb-foot psb-foot-daftar">
    <div class="psb-wrap psb-foot-daftar-inner">
        <div class="psb-foot-daftar-copy">
            <strong><?= e($siteName !== '' ? $siteName : 'A.P.I Nailul Muna') ?></strong>
            <?php if ($address !== ''): ?>
            <p><?= e($address) ?></p>
            <?php endif; ?>
            <p>
                <a href="<?= e($whatsapp) ?>" target="_blank" rel="noopener">WhatsApp <?= e($phone) ?></a>
                <?php if ($email !== ''): ?>
                · <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a>
                <?php endif; ?>
            </p>
            <?php if ($isHome && ($footerLinks !== [] || $appButtons !== [])): ?>
            <p class="psb-foot-links">
                <?php foreach ($footerLinks as $link): ?>
                <a href="<?= e((string) ($link['url'] ?? '#')) ?>" target="_blank" rel="noopener"><?= e((string) ($link['label'] ?? '')) ?></a>
                <?php endforeach; ?>
                <?php foreach ($appButtons as $app): ?>
                <a href="<?= e(public_url((string) ($app['url'] ?? ''))) ?>"><?= e((string) ($app['label'] ?? '')) ?></a>
                <?php endforeach; ?>
            </p>
            <?php endif; ?>
        </div>
        <a class="psb-btn psb-btn-gold" href="formulir.php">Daftar Sekarang</a>
    </div>
</footer>
<?php if ($whatsapp !== ''): ?>
<a class="psb-wa-float" href="<?= e($whatsapp) ?>" target="_blank" rel="noopener" aria-label="Chat WhatsApp">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 3.1A8.9 8.9 0 0 0 3.2 12c0 1.57.41 3.1 1.2 4.45L3 21l4.7-1.23A8.9 8.9 0 0 0 12.04 21 8.9 8.9 0 0 0 21 12.05 8.9 8.9 0 0 0 12.04 3.1Zm5.17 12.64c-.22.62-1.28 1.18-1.78 1.22-.46.04-.82.2-2.76-.58-2.34-.94-3.84-3.3-3.96-3.45-.11-.16-1-1.33-1-2.54s.63-1.8.86-2.05c.22-.24.48-.3.64-.3h.46c.15 0 .35-.06.54.41.22.54.74 1.86.8 2 .07.14.11.3.02.48-.09.18-.13.3-.26.46-.13.16-.27.35-.39.47-.13.13-.26.27-.11.52.15.24.66 1.09 1.42 1.76 1 .88 1.82 1.16 2.08 1.29.26.13.41.11.56-.07.16-.18.66-.77.84-1.03.18-.26.35-.22.59-.13.24.09 1.52.72 1.78.85.26.13.43.2.5.3.06.11.06.64-.16 1.26Z"/></svg>
</a>
<?php endif; ?>
<script src="assets/js/site.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/site.js') ?>"></script>
<?php if ($isHome): ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js"></script>
<?php endif; ?>
</body>
</html>
