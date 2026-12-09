<?php
/**
 * @var array<string,mixed> $doc
 * @var string $slug
 * @var array<string,string> $settings
 * @var string $head
 * @var string $content
 * @var array{header:list<array{title:string,url:string}>,footer:list<array{title:string,url:string}>} $menus
 * @var bool $editing
 * @var string $csrf
 * @var array{header:array<string,mixed>,footer:array<string,mixed>} $themeSettings values of "settings" in theme.json
 */
$asset = static fn(string $file): string => $file . '?v=' . (is_file(BOT_AICMS_ROOT . $file) ? filemtime(BOT_AICMS_ROOT . $file) : 1);
$site = $settings['site_name'] ?? '';
$phone = $settings['org_phone'] ?? '';
$email = $settings['org_email'] ?? '';
$header = $themeSettings['header'];
$footer = $themeSettings['footer'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= $head ?>

    <link rel="stylesheet" href="<?= ba_e($asset('/assets/app.css')) ?>">
<?php if ($editing): ?>
    <meta name="ba-csrf" content="<?= ba_e($csrf) ?>">
    <script src="<?= ba_e($asset('/assets/editor.js')) ?>" defer></script>
<?php endif; ?>
    <script src="<?= ba_e($asset('/assets/app.js')) ?>" defer></script>
</head>
<body<?= $editing ? ' class="is-editing"' : '' ?>>
    <header class="site-header" data-ba-region="header">
        <div class="container bar">
            <a class="brand" href="/"><?= ba_e($site) ?><?php if ($header['tagline'] !== ''): ?> <small class="tagline"><?= ba_e($header['tagline']) ?></small><?php endif; ?></a>
            <nav class="nav" aria-label="Основное меню" data-ba-region="menu">
<?php foreach ($menus['header'] as $item): ?>
                <a href="<?= ba_e($item['url']) ?>"><?= ba_e($item['title']) ?></a>
<?php endforeach; ?>
            </nav>
<?php if ($header['show_phone'] && $phone !== ''): ?>
            <a class="phone" href="tel:<?= ba_e(preg_replace('/[^+0-9]/', '', $phone)) ?>"><?= ba_e($phone) ?></a>
<?php endif; ?>
        </div>
    </header>
    <main>
<?= $content ?>

    </main>
    <footer class="site-footer" data-ba-region="footer">
        <div class="container bar">
            <span>&copy; <?= ba_e(date('Y')) ?> <?= ba_e($site) ?></span>
<?php if ($footer['show_contacts'] && ($phone !== '' || $email !== '')): ?>
            <span class="contacts"><?php if ($phone !== ''): ?><a href="tel:<?= ba_e(preg_replace('/[^+0-9]/', '', $phone)) ?>"><?= ba_e($phone) ?></a><?php endif; ?><?php if ($email !== ''): ?> <a href="mailto:<?= ba_e($email) ?>"><?= ba_e($email) ?></a><?php endif; ?></span>
<?php endif; ?>
            <nav class="nav" aria-label="Нижнее меню" data-ba-region="menu">
<?php foreach ($menus['footer'] as $item): ?>
                <a href="<?= ba_e($item['url']) ?>"><?= ba_e($item['title']) ?></a>
<?php endforeach; ?>
            </nav>
        </div>
<?php if ($footer['note'] !== ''): ?>
        <div class="container"><p class="note"><?= ba_e($footer['note']) ?></p></div>
<?php endif; ?>
    </footer>
</body>
</html>
