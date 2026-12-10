<?php /** @var array<string,mixed> $data */ /** @var string $id */ /** @var string $slug */ ?>
        <section class="section" id="<?= ba_e($id) ?>">
            <div class="container narrow">
<?php if (($data['heading'] ?? '') !== '' || $editing): ?>
                <h2<?= ba_edit('heading') ?>><?= ba_e($data['heading'] ?? '') ?></h2>
<?php endif; ?>
<?php if (($data['subtitle'] ?? '') !== ''): ?>
                <p class="lead"<?= ba_edit('subtitle', true) ?>><?= ba_e($data['subtitle']) ?></p>
<?php endif; ?>
                <form class="lead-form ba-form" data-lead data-page="<?= ba_e($slug) ?>" data-success="<?= ba_e((string)($data['success_text'] ?? 'Спасибо, заявка отправлена.')) ?>" method="post" action="/_/lead">
<?php foreach (($data['fields'] ?? []) as $i => $field): ?>
<?php
$label = (string)($field['label'] ?? 'Поле');
$type = (string)($field['type'] ?? 'text');
$required = !empty($field['required']);
$req = $required ? ' required' : '';
$name = 'f' . (int)$i;
?>
<?php if ($type === 'textarea'): ?>
                    <textarea name="<?= ba_e($name) ?>" data-label="<?= ba_e($label) ?>" placeholder="<?= ba_e($label) ?>" maxlength="2000" rows="3"<?= $req ?>></textarea>
<?php elseif ($type === 'select'): ?>
                    <select name="<?= ba_e($name) ?>" data-label="<?= ba_e($label) ?>" aria-label="<?= ba_e($label) ?>"<?= $req ?>>
                        <option value=""><?= ba_e($label) ?></option>
<?php foreach (preg_split('/\R/u', (string)($field['options'] ?? '')) ?: [] as $option): ?>
<?php $option = trim($option); if ($option === '') { continue; } ?>
                        <option value="<?= ba_e($option) ?>"><?= ba_e($option) ?></option>
<?php endforeach; ?>
                    </select>
<?php else: ?>
                    <input name="<?= ba_e($name) ?>" data-label="<?= ba_e($label) ?>" type="<?= $type === 'email' ? 'email' : ($type === 'tel' ? 'tel' : 'text') ?>"
                           placeholder="<?= ba_e($label) ?>" maxlength="<?= $type === 'email' ? 200 : 150 ?>" autocomplete="<?= $type === 'tel' ? 'tel' : 'on' ?>"<?= $req ?>>
<?php endif; ?>
<?php endforeach; ?>
<?php if (!empty($data['consent'])): ?>
                    <label class="chk"><input type="checkbox" name="consent" value="1" required><span><?= ba_e((string)($data['consent_text'] ?? 'Согласен на обработку персональных данных')) ?></span></label>
<?php endif; ?>
                    <input class="hp" name="website_hp" type="text" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <input name="token" type="hidden" value="">
                    <button class="btn" type="submit"<?= ba_edit('button_text') ?>><?= ba_e((string)($data['button_text'] ?? 'Отправить')) ?></button>
                    <p class="form-status" role="status"></p>
                </form>
            </div>
        </section>
