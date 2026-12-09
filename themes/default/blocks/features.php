<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
        <section class="section" id="<?= ba_e($id) ?>">
            <div class="container">
<?php if (($data['heading'] ?? '') !== '' || $editing): ?>
                <h2<?= ba_edit('heading') ?>><?= ba_e($data['heading'] ?? '') ?></h2>
<?php endif; ?>
                <div class="bento">
<?php foreach ($data['items'] ?? [] as $i => $item): ?>
                    <article class="tile<?= ($item['size'] ?? '') === 'wide' ? ' tile-wide' : '' ?>">
                        <h3<?= ba_edit("items.{$i}.title") ?>><?= ba_e($item['title']) ?></h3>
                        <p<?= ba_edit("items.{$i}.text", true) ?>><?= ba_e($item['text'] ?? '') ?></p>
                    </article>
<?php endforeach; ?>
                </div>
            </div>
        </section>
