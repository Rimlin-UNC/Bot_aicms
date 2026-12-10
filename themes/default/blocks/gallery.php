<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
<?php $columns = in_array((string)($data['columns'] ?? ''), ['2', '4'], true) ? (string)$data['columns'] : '3'; ?>
        <section class="section" id="<?= ba_e($id) ?>">
            <div class="container">
<?php if (($data['heading'] ?? '') !== '' || $editing): ?>
                <h2<?= ba_edit('heading') ?>><?= ba_e($data['heading'] ?? '') ?></h2>
<?php endif; ?>
                <div class="ba-gallery cols-<?= ba_e($columns) ?>">
<?php foreach ($data['images'] ?? [] as $i => $img): ?>
<?php $src = (string)($img['src'] ?? ''); $alt = (string)($img['alt'] ?? ''); ?>
<?php if ($src === '') { continue; } ?>
<?php if (!empty($data['lightbox'])): ?>
                    <a class="gal-item" href="<?= ba_e($src) ?>" data-gallery="gal-<?= ba_e($id) ?>" data-title="<?= ba_e($alt) ?>"><?= ba_img($src, $alt, ['sizes' => '(min-width: 1100px) 340px, (min-width: 760px) 33vw, 50vw']) ?></a>
<?php else: ?>
                    <div class="gal-item"><?= ba_img($src, $alt, ['sizes' => '(min-width: 1100px) 340px, (min-width: 760px) 33vw, 50vw']) ?></div>
<?php endif; ?>
<?php endforeach; ?>
                </div>
            </div>
        </section>
