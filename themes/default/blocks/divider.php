<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
<?php $style = (string)($data['style'] ?? '') === 'dots' ? 'dots' : 'line'; ?>
<?php $size = in_array((string)($data['size'] ?? ''), ['small', 'large'], true) ? (string)$data['size'] : 'normal'; ?>
<?php if ($style === 'dots'): ?>
        <div class="ba-divider div-dots div-<?= ba_e($size) ?>" id="<?= ba_e($id) ?>" role="separator" aria-hidden="true"><i></i><i></i><i></i></div>
<?php else: ?>
        <hr class="ba-divider div-line div-<?= ba_e($size) ?>" id="<?= ba_e($id) ?>">
<?php endif; ?>
