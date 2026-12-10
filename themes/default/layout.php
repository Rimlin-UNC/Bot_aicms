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

/** One item of a menu: a link, or a link with a dropdown of children (hover on desktop, tap on touch screens). */
$navItem = static function (array $item): string {
    $children = is_array($item['children'] ?? null) ? $item['children'] : [];
    $link = '<a href="' . ba_e((string)$item['url']) . '">' . ba_e((string)$item['title']) . '</a>';
    if ($children === []) {
        return "\n                " . $link;
    }
    $caret = '<svg class="nav-caret" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>';
    $out = "\n                " . '<div class="nav-item has-kids">'
        . '<a class="nav-parent" href="' . ba_e((string)$item['url']) . '" aria-haspopup="true" aria-expanded="false">'
        . ba_e((string)$item['title']) . $caret . '</a>'
        . '<div class="submenu">';
    foreach ($children as $kid) {
        if (!is_array($kid)) {
            continue;
        }
        $out .= '<a href="' . ba_e((string)($kid['url'] ?? '')) . '">' . ba_e((string)($kid['title'] ?? '')) . '</a>';
    }
    return $out . '</div></div>';
};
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
<?php foreach ($menus['header'] as $item): ?><?= $navItem($item) ?>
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
<?php foreach ($menus['footer'] as $item): ?><?= $navItem($item) ?>
<?php endforeach; ?>
            </nav>
        </div>
<?php if ($footer['note'] !== ''): ?>
        <div class="container"><p class="note"><?= ba_e($footer['note']) ?></p></div>
<?php endif; ?>
    </footer>
</body>
</html>
