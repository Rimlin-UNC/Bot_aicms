<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
        <section class="section" id="<?= ba_e($id) ?>">
            <article class="container narrow">
<?php if (($data['heading'] ?? '') !== '' || $editing): ?>
                <h2<?= ba_edit('heading') ?>><?= ba_e($data['heading'] ?? '') ?></h2>
<?php endif; ?>
                <div class="rich"<?= ba_edit_rich('body') ?>><?= ba_rich($data['body'] ?? '') ?></div>
            </article>
        </section>
