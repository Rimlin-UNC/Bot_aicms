<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
        <section class="section" id="<?= ba_e($id) ?>">
            <div class="container narrow">
<?php if (($data['heading'] ?? '') !== '' || $editing): ?>
                <h2<?= ba_edit('heading') ?>><?= ba_e($data['heading'] ?? '') ?></h2>
<?php endif; ?>
                <div class="ba-tabs" data-ba-tabs>
                    <div class="ba-tablist" role="tablist">
<?php foreach (($data['items'] ?? []) as $i => $item): ?>
                        <button class="ba-tab" type="button" role="tab" id="<?= ba_e($id) ?>-tab-<?= (int)$i ?>"
                                aria-controls="<?= ba_e($id) ?>-panel-<?= (int)$i ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"
                                tabindex="<?= $i === 0 ? '0' : '-1' ?>"<?= ba_edit("items.{$i}.title") ?>><?= ba_e($item['title'] ?? '') ?></button>
<?php endforeach; ?>
                    </div>
                    <div class="ba-tabpanels">
<?php foreach (($data['items'] ?? []) as $i => $item): ?>
                        <div class="ba-tabpanel" role="tabpanel" id="<?= ba_e($id) ?>-panel-<?= (int)$i ?>"
                             aria-labelledby="<?= ba_e($id) ?>-tab-<?= (int)$i ?>">
                            <div class="prose"<?= ba_edit("items.{$i}.content", true) ?>><?= ba_e($item['content'] ?? '') ?></div>
                        </div>
<?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
