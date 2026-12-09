<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
        <section class="section" id="<?= ba_e($id) ?>">
            <div class="container narrow">
<?php if (($data['heading'] ?? '') !== '' || $editing): ?>
                <h2<?= ba_edit('heading') ?>><?= ba_e($data['heading'] ?? '') ?></h2>
<?php endif; ?>
                <div class="prose"<?= ba_edit('body', true) ?>><?= ba_e($data['body'] ?? '') ?></div>
            </div>
        </section>
