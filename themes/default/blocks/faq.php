<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
        <section class="section" id="<?= ba_e($id) ?>">
            <div class="container narrow">
<?php if (($data['heading'] ?? '') !== '' || $editing): ?>
                <h2<?= ba_edit('heading') ?>><?= ba_e($data['heading'] ?? '') ?></h2>
<?php endif; ?>
<?php foreach ($data['items'] ?? [] as $i => $item): ?>
                <details class="faq-item"<?= $editing ? ' open' : '' ?>>
                    <summary<?= ba_edit("items.{$i}.q") ?>><?= ba_e($item['q']) ?></summary>
                    <div class="prose"<?= ba_edit("items.{$i}.a", true) ?>><?= ba_e($item['a']) ?></div>
                </details>
<?php endforeach; ?>
            </div>
        </section>
