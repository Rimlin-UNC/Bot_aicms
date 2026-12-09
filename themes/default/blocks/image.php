<?php /** @var array<string,mixed> $data */ /** @var string $id */
$wide = !empty($data['wide']);
?>
        <section class="section" id="<?= ba_e($id) ?>">
            <div class="container<?= $wide ? '' : ' narrow' ?>">
                <figure class="figure">
                    <?= ba_img((string)($data['src'] ?? ''), (string)($data['alt'] ?? ''), ['priority' => !empty($data['priority']), 'sizes' => $wide ? '(min-width: 1100px) 1060px, 100vw' : '(min-width: 760px) 720px, 100vw']) ?>

<?php if (($data['caption'] ?? '') !== '' || $editing): ?>
                    <figcaption<?= ba_edit('caption') ?>><?= ba_e($data['caption'] ?? '') ?></figcaption>
<?php endif; ?>
                </figure>
            </div>
        </section>
