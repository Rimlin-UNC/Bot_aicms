<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
<?php
$icon = (string)($data['icon'] ?? 'sparkles');
$size = in_array((string)($data['size'] ?? ''), ['s', 'l'], true) ? (string)$data['size'] : 'm';
$color = in_array((string)($data['color'] ?? ''), ['muted', 'text'], true) ? (string)$data['color'] : 'accent';
$link = trim((string)($data['link'] ?? ''));
$inner = '<svg class="ico ico-' . $size . '" viewBox="0 0 24 24" aria-hidden="true"><use href="/assets/vendor/lucide/sprite.svg#' . ba_e($icon) . '"></use></svg>';
?>
        <section class="section" id="<?= ba_e($id) ?>">
            <div class="container narrow ba-iconblock color-<?= ba_e($color) ?>">
<?php if ($link !== ''): ?>
                <a class="ba-iconlink" href="<?= ba_e($link) ?>"><?= $inner ?></a>
<?php else: ?>
                <?= $inner ?>
<?php endif; ?>
            </div>
        </section>
