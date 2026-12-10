<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
        <section class="section" id="<?= ba_e($id) ?>">
            <div class="container">
<?php if (($data['heading'] ?? '') !== '' || $editing): ?>
                <h2<?= ba_edit('heading') ?>><?= ba_e($data['heading'] ?? '') ?></h2>
<?php endif; ?>
                <div class="btn-row align-<?= ba_e((string)($data['align'] ?? 'left')) ?> size-<?= ba_e((string)($data['size'] ?? 'm')) ?>">
<?php foreach ($data['items'] ?? [] as $i => $item): ?>
<?php $style = in_array((string)($item['style'] ?? ''), ['secondary', 'ghost', 'link'], true) ? (string)$item['style'] : 'primary'; ?>
                    <a class="btn btn-<?= ba_e($style) ?>" href="<?= ba_e((string)($item['url'] ?? '#')) ?>"<?= ba_edit("items.{$i}.label") ?>>
<?php $icon = (string)($item['icon'] ?? 'none'); ?>
<?php if ($icon !== '' && $icon !== 'none'): ?><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><use href="/assets/vendor/lucide/sprite.svg#<?= ba_e($icon) ?>"></use></svg><?php endif; ?>
                        <?= ba_e($item['label'] ?? '') ?>
                    </a>
<?php endforeach; ?>
                </div>
            </div>
        </section>
