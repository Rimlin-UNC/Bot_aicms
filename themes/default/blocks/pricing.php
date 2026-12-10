<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
        <section class="section" id="<?= ba_e($id) ?>">
            <div class="container">
<?php if (($data['heading'] ?? '') !== '' || $editing): ?>
                <h2<?= ba_edit('heading') ?>><?= ba_e($data['heading'] ?? '') ?></h2>
<?php endif; ?>
                <div class="price-row">
<?php foreach (($data['items'] ?? []) as $i => $item): ?>
                    <article class="price-card<?= !empty($item['highlight']) ? ' price-hot' : '' ?>">
<?php if (($item['name'] ?? '') !== ''): ?><h3<?= ba_edit("items.{$i}.name") ?>><?= ba_e($item['name']) ?></h3><?php endif; ?>
                        <div class="price-value"<?= ba_edit("items.{$i}.price") ?>><?= ba_e((string)($item['price'] ?? '')) ?></div>
<?php if (($item['period'] ?? '') !== ''): ?><div class="price-period"<?= ba_edit("items.{$i}.period") ?>><?= ba_e($item['period']) ?></div><?php endif; ?>
<?php $features = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string)($item['features'] ?? '')) ?: []))); ?>
<?php if ($features !== []): ?>
                        <ul class="price-feats">
<?php foreach ($features as $feature): ?>
                            <li><?= ba_e($feature) ?></li>
<?php endforeach; ?>
                        </ul>
<?php endif; ?>
<?php if (($item['button_text'] ?? '') !== ''): ?>
                        <a class="btn <?= !empty($item['highlight']) ? '' : 'btn-secondary' ?>" href="<?= ba_e((string)($item['button_url'] ?? '#')) ?>"<?= ba_edit("items.{$i}.button_text") ?>><?= ba_e($item['button_text']) ?></a>
<?php endif; ?>
                    </article>
<?php endforeach; ?>
                </div>
            </div>
        </section>
