<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
<?php
$text = (string)($data['text'] ?? '');
$speed = in_array((string)($data['speed'] ?? ''), ['slow', 'fast'], true) ? (string)$data['speed'] : 'normal';
$direction = (string)($data['direction'] ?? '') === 'right' ? 'right' : 'left';
?>
        <section class="ba-marquee marquee-<?= ba_e($speed) ?> marquee-<?= ba_e($direction) ?>" id="<?= ba_e($id) ?>">
            <div class="marquee-track">
                <span class="marquee-part"<?= ba_edit('text') ?>><?= ba_e($text) ?></span>
                <span class="marquee-part" aria-hidden="true"><?= ba_e($text) ?></span>
            </div>
        </section>
