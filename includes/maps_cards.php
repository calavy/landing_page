<?php
declare(strict_types=1);

/** @var array<string, mixed> $s */
$mapsLocations = maps_locations($s);
if ($mapsLocations === []) {
    return;
}
$mapsClass = trim((string) ($mapsClass ?? 'maps-grid'));
?>
<div class="<?= e($mapsClass) ?>">
    <?php foreach ($mapsLocations as $location): ?>
    <article class="maps-card">
        <h3 class="maps-card-title"><?= e($location['title']) ?></h3>
        <div class="maps-card-frame">
            <iframe
                src="<?= e($location['embed']) ?>"
                title="Peta <?= e($location['title']) ?>"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen
            ></iframe>
        </div>
        <a class="maps-card-link" href="<?= e($location['open']) ?>" target="_blank" rel="noopener">Buka di Google Maps</a>
    </article>
    <?php endforeach; ?>
</div>
