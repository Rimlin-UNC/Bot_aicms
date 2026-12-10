<?php /** @var array<string,mixed> $data */ /** @var string $id */ ?>
<?php $height = (string)($data['height'] ?? 'auto'); ?>
<?php $interval = max(3, min(15, (int)($data['interval'] ?? 5))); ?>
        <section class="section" id="<?= ba_e($id) ?>">
            <div class="container">
<?php if (($data['heading'] ?? '') !== '' || $editing): ?>
                <h2<?= ba_edit('heading') ?>><?= ba_e($data['heading'] ?? '') ?></h2>
<?php endif; ?>
                <div class="swiper ba-slider h-<?= ba_e($height) ?>" data-ba-slider
                     data-autoplay="<?= !empty($data['autoplay']) ? '1' : '0' ?>" data-interval="<?= $interval ?>"
                     data-arrows="<?= !empty($data['arrows']) ? '1' : '0' ?>" data-dots="<?= !empty($data['dots']) ? '1' : '0' ?>">
                    <div class="swiper-wrapper">
<?php foreach ($data['items'] ?? [] as $i => $item): ?>
                        <div class="swiper-slide ba-slide">
<?php if (($item['image'] ?? '') !== ''): ?>
                            <figure class="ba-slide-img"><?= ba_img((string)$item['image'], (string)($item['title'] ?? ''), ['sizes' => '(min-width: 1100px) 1060px, 100vw']) ?></figure>
<?php endif; ?>
                            <div class="ba-slide-body">
<?php if (($item['title'] ?? '') !== '' || $editing): ?>
                                <h3<?= ba_edit("items.{$i}.title") ?>><?= ba_e($item['title'] ?? '') ?></h3>
<?php endif; ?>
<?php if (($item['text'] ?? '') !== '' || $editing): ?>
                                <p<?= ba_edit("items.{$i}.text", true) ?>><?= ba_e($item['text'] ?? '') ?></p>
<?php endif; ?>
<?php if (($item['url'] ?? '') !== ''): ?>
                                <a class="btn btn-secondary" href="<?= ba_e((string)$item['url']) ?>">Подробнее</a>
<?php endif; ?>
                            </div>
                        </div>
<?php endforeach; ?>
                    </div>
<?php if (!empty($data['arrows'])): ?>
                    <div class="swiper-button-prev" aria-label="Предыдущий слайд"></div>
                    <div class="swiper-button-next" aria-label="Следующий слайд"></div>
<?php endif; ?>
<?php if (!empty($data['dots'])): ?>
                    <div class="swiper-pagination"></div>
<?php endif; ?>
                </div>
            </div>
        </section>
