<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
        <section class="section" id="<?= ba_e($id) ?>">
            <div class="container">
<?php if (($data['heading'] ?? '') !== '' || $editing): ?>
                <h2<?= ba_edit('heading') ?>><?= ba_e($data['heading'] ?? '') ?></h2>
<?php endif; ?>
<?php if (($data['subtitle'] ?? '') !== '' || $editing): ?>
                <p class="lead"<?= ba_edit('subtitle', true) ?>><?= ba_e($data['subtitle'] ?? '') ?></p>
<?php endif; ?>
<?php
$rates = array_values(is_array($data['rates'] ?? null) ? $data['rates'] : []);
$services = array_values(is_array($data['services'] ?? null) ? $data['services'] : []);
$areaMin = max(1, (int)($data['area_min'] ?? 40));
$areaMax = max($areaMin, (int)($data['area_max'] ?? 180));
$area = min(max((int)($data['area_default'] ?? 100), $areaMin), $areaMax);
$rateIndex = $rates === [] ? 0 : min(max((int)($data['rate_default'] ?? 0), 0), count($rates) - 1);
$rate = $rates[$rateIndex] ?? ['label' => '', 'price' => 0];
$ratePrice = (int)($rate['price'] ?? 0);
$base = $area * $ratePrice;
$total = $base;
$included = [];
foreach ($services as $service) {
    if (!empty($service['on'])) {
        $sum = $area * (int)($service['price'] ?? 0);
        $total += $sum;
        $included[] = ['name' => (string)($service['name'] ?? ''), 'sum' => $sum];
    }
}
$fmt = static fn(int $v): string => number_format($v, 0, '', ' ');
?>
                <div class="calc" data-ba-calc>
                    <div class="calc-controls">
                        <div class="calc-field">
                            <div class="calc-legend">Площадь дома — <output data-calc-area-out><?= $area ?></output> м²</div>
                            <input class="calc-range" type="range" data-calc-area min="<?= $areaMin ?>" max="<?= $areaMax ?>" value="<?= $area ?>" aria-label="Площадь дома, м²">
                            <div class="calc-ends"><span><?= $areaMin ?> м²</span><span><?= $areaMax ?> м²</span></div>
                        </div>
                        <fieldset class="calc-field">
                            <legend>Толщина СИП-панели</legend>
                            <div class="calc-opts">
<?php foreach ($rates as $i => $r): ?>
                                <label class="calc-opt"><input type="radio" name="<?= ba_e($id) ?>-rate" value="<?= (int)($r['price'] ?? 0) ?>" data-label="<?= ba_e((string)($r['label'] ?? '')) ?>"<?= $i === $rateIndex ? ' checked' : '' ?>><span<?= ba_edit("rates.{$i}.label") ?>><?= ba_e((string)($r['label'] ?? '')) ?></span></label>
<?php endforeach; ?>
                            </div>
                        </fieldset>
                        <fieldset class="calc-field">
                            <legend>Услуги</legend>
                            <div class="calc-opts">
<?php foreach ($services as $i => $s): ?>
                                <label class="calc-opt"><input type="checkbox" name="<?= ba_e($id) ?>-svc" value="<?= (int)($s['price'] ?? 0) ?>" data-name="<?= ba_e((string)($s['name'] ?? '')) ?>"<?= !empty($s['on']) ? ' checked' : '' ?>><span<?= ba_edit("services.{$i}.name") ?>><?= ba_e((string)($s['name'] ?? '')) ?></span><small>+ <?= $fmt((int)($s['price'] ?? 0)) ?> ₽/м²</small></label>
<?php endforeach; ?>
                            </div>
                        </fieldset>
                    </div>
                    <div class="calc-total">
                        <div class="calc-caption">Предварительная стоимость</div>
                        <div class="calc-sum"><b data-calc-total><?= $fmt($total) ?></b> ₽</div>
<?php if (($data['note'] ?? '') !== ''): ?>
                        <p class="calc-note"<?= ba_edit('note') ?>><?= ba_e($data['note']) ?></p>
<?php endif; ?>
                        <ul class="calc-breakdown" data-calc-breakdown>
                            <li><span>Домокомплект (<?= $area ?> м² × <?= ba_e((string)($rate['label'] ?? '')) ?>)</span><b><?= $fmt($base) ?> ₽</b></li>
<?php foreach ($included as $row): ?>
                            <li><span><?= ba_e($row['name']) ?></span><b><?= $fmt($row['sum']) ?> ₽</b></li>
<?php endforeach; ?>
                        </ul>
<?php if (($data['cta_text'] ?? '') !== ''): ?>
                        <a class="btn" href="<?= ba_e((string)($data['cta_url'] ?? '#')) ?>"<?= ba_edit('cta_text') ?>><?= ba_e($data['cta_text']) ?></a>
<?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
