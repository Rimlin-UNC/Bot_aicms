<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
        <section class="section" id="<?= ba_e($id) ?>">
            <div class="container">
<?php if (($data['heading'] ?? '') !== '' || $editing): ?>
                <h2<?= ba_edit('heading') ?>><?= ba_e($data['heading'] ?? '') ?></h2>
<?php endif; ?>
                <div class="team-row">
<?php foreach (($data['items'] ?? []) as $i => $item): ?>
                    <article class="team-card">
<?php if (($item['photo'] ?? '') !== ''): ?>
                        <div class="team-photo"><?= ba_img((string)$item['photo'], (string)($item['name'] ?? ''), ['sizes' => '240px']) ?></div>
<?php else: ?>
                        <div class="team-photo team-photo-empty" aria-hidden="true"><svg viewBox="0 0 24 24"><use href="/assets/vendor/lucide/sprite.svg#users"></use></svg></div>
<?php endif; ?>
                        <h3<?= ba_edit("items.{$i}.name") ?>><?= ba_e((string)($item['name'] ?? '')) ?></h3>
<?php if (($item['role'] ?? '') !== ''): ?><p class="team-role"<?= ba_edit("items.{$i}.role") ?>><?= ba_e($item['role']) ?></p><?php endif; ?>
<?php if (($item['text'] ?? '') !== ''): ?><p class="prose"<?= ba_edit("items.{$i}.text", true) ?>><?= ba_e($item['text']) ?></p><?php endif; ?>
                    </article>
<?php endforeach; ?>
                </div>
            </div>
        </section>
