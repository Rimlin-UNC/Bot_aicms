<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
        <section class="section" id="<?= ba_e($id) ?>">
            <div class="container">
<?php if (($data['heading'] ?? '') !== '' || $editing): ?>
                <h2<?= ba_edit('heading') ?>><?= ba_e($data['heading'] ?? '') ?></h2>
<?php endif; ?>
                <div class="quote-row">
<?php foreach (($data['items'] ?? []) as $i => $item): ?>
                    <figure class="quote-card">
                        <svg class="quote-mark" viewBox="0 0 24 24" aria-hidden="true"><use href="/assets/vendor/lucide/sprite.svg#quote"></use></svg>
                        <blockquote class="prose"<?= ba_edit("items.{$i}.quote", true) ?>><?= ba_e((string)($item['quote'] ?? '')) ?></blockquote>
                        <figcaption>
<?php if (($item['photo'] ?? '') !== ''): ?><?= ba_img((string)$item['photo'], '', ['class' => 'quote-photo', 'sizes' => '56px']) ?><?php endif; ?>
                            <span><b<?= ba_edit("items.{$i}.name") ?>><?= ba_e((string)($item['name'] ?? '')) ?></b><?php if (($item['role'] ?? '') !== ''): ?><small<?= ba_edit("items.{$i}.role") ?>><?= ba_e($item['role']) ?></small><?php endif; ?></span>
                        </figcaption>
                    </figure>
<?php endforeach; ?>
                </div>
            </div>
        </section>
