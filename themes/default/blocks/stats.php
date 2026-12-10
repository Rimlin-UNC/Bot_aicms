<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
        <section class="section" id="<?= ba_e($id) ?>">
            <div class="container">
<?php if (($data['heading'] ?? '') !== '' || $editing): ?>
                <h2<?= ba_edit('heading') ?>><?= ba_e($data['heading'] ?? '') ?></h2>
<?php endif; ?>
                <div class="stats-row">
<?php foreach (($data['items'] ?? []) as $i => $item): ?>
<?php $value = max(0, (int)($item['value'] ?? 0)); ?>
                    <div class="stat">
                        <div class="stat-num"><span class="ba-count" data-count="<?= $value ?>"><?= ba_e(number_format($value, 0, '', ' ')) ?></span><span class="stat-suffix"<?= ba_edit("items.{$i}.suffix") ?>><?= ba_e((string)($item['suffix'] ?? '')) ?></span></div>
                        <div class="stat-label"<?= ba_edit("items.{$i}.label") ?>><?= ba_e((string)($item['label'] ?? '')) ?></div>
                    </div>
<?php endforeach; ?>
                </div>
            </div>
        </section>
