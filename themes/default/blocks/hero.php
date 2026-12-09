<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
        <section class="hero" id="<?= ba_e($id) ?>">
            <div class="container">
                <h1<?= ba_edit('h1') ?>><?= ba_e($data['h1'] ?? '') ?></h1>
<?php if (($data['subtitle'] ?? '') !== '' || $editing): ?>
                <p class="lead"<?= ba_edit('subtitle', true) ?>><?= ba_e($data['subtitle'] ?? '') ?></p>
<?php endif; ?>
<?php if (($data['cta_text'] ?? '') !== ''): ?>
                <a class="btn" href="<?= ba_e($data['cta_url'] ?? '#') ?>"<?= ba_edit('cta_text') ?>><?= ba_e($data['cta_text']) ?></a>
<?php endif; ?>
            </div>
        </section>
