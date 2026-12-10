<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
<?php
$embed = trim((string)($data['embed_url'] ?? ''));
$allowed = ['https://www.openstreetmap.org/export/embed.html', 'https://www.google.com/maps/embed', 'https://yandex.ru/map-widget/', 'https://yandex.com/map-widget/'];
$ok = false;
foreach ($allowed as $prefix) {
    if (str_starts_with($embed, $prefix)) {
        $ok = true;
        break;
    }
}
$height = in_array((string)($data['height'] ?? ''), ['320', '520'], true) ? (string)$data['height'] : '420';
?>
        <section class="section" id="<?= ba_e($id) ?>">
            <div class="container">
<?php if ($ok): ?>
                <div class="ba-map map-h-<?= ba_e($height) ?>">
                    <iframe src="<?= ba_e($embed) ?>" title="<?= ba_e(($data['caption'] ?? '') !== '' ? (string)$data['caption'] : 'Карта') ?>"
                            loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                </div>
<?php if (($data['caption'] ?? '') !== '' || $editing): ?>
                <p class="map-caption"<?= ba_edit('caption') ?>><?= ba_e((string)($data['caption'] ?? '')) ?></p>
<?php endif; ?>
<?php elseif ($editing): ?>
                <div class="notice">Адрес карты не распознан: нужен код вставки OpenStreetMap, Яндекс.Карт или Google Maps (см. подсказку в настройках блока).</div>
<?php endif; ?>
            </div>
        </section>
