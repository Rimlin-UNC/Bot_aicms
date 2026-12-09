<?php
declare(strict_types=1);

/** HTML-escape for templates. */
function ba_e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** UTC timestamp in the format stored in the database. */
function ba_now(): string
{
    return gmdate('Y-m-d\TH:i:s\Z');
}

/**
 * A setting of the site for a template: ba_setting('org_phone'), ba_setting('theme.footer.note'). Empty string when not set.
 * The layout also gets them all in $settings and the theme's own ones typed in $themeSettings.
 */
function ba_setting(string $key, string $default = ''): string
{
    return \Bot_aicms\Renderer::$settings[$key] ?? $default;
}

/** Attributes that make a template field editable in place; empty outside edit mode. */
function ba_edit(string $field, bool $multiline = false): string
{
    $ctx = \Bot_aicms\Renderer::$context;
    if (!$ctx['editing']) {
        return '';
    }
    return ' data-ba-slug="' . ba_e($ctx['slug']) . '" data-ba-block="' . ba_e($ctx['block']) . '" data-ba-field="' . ba_e($field) . '"' . ($multiline ? ' data-ba-multi' : '');
}

/**
 * Attributes for a richtext field edited in place: the page editor gives it a toolbar (bold, italic, link, headings, lists,
 * quote) and saves HTML. Print the value with ba_rich().
 */
function ba_edit_rich(string $field): string
{
    $attrs = ba_edit($field, true);
    return $attrs === '' ? '' : $attrs . ' data-ba-rich';
}

/**
 * HTML of a richtext field for a template, cleaned by the same white list as on saving (the page is cached, and a value
 * written before a change of the rules is cleaned again here). Print it as is, without ba_e().
 */
function ba_rich(mixed $html): string
{
    return is_string($html) ? \Bot_aicms\RichText::sanitize($html) : '';
}

/**
 * A picture for a template, ready for a fast phone: srcset in several widths, AVIF where the server can make it, real width and
 * height (no layout shift), lazy loading, and with 'priority' => true (the main picture of the first screen, one per page)
 * fetchpriority and a preload line in the <head>. Print the result as is. See Picture.
 *
 * @param array{class?:string,sizes?:string,priority?:bool,lazy?:bool,width?:int,height?:int,attrs?:array<string,string>} $options
 */
function ba_img(string $src, string $alt = '', array $options = []): string
{
    return \Bot_aicms\Picture::render($src, $alt, $options);
}

/** Adds a cache tag to the page being rendered: Cache::invalidate([$tag]) then drops its cached copy. */
function ba_cache_tag(string $tag): void
{
    \Bot_aicms\Renderer::addTag($tag);
}

/**
 * Published child pages of $parent ('' is the page being rendered) for a listing in a block: slug, title, meta_description,
 * og_image, published_at. Sorted by sort_order, then the newest first. The cached page is dropped when a child changes.
 *
 * @return list<array{slug:string,title:string,meta_description:string,og_image:string,published_at:string,sort_order:int}>
 */
function ba_child_pages(string $parent = '', int $limit = 100): array
{
    $parent = trim($parent, '/');
    if ($parent === '') {
        $parent = \Bot_aicms\Renderer::$context['slug'];
    }
    if ($parent === '' || !\Bot_aicms\Pages::slugValid($parent)) {
        return [];
    }
    ba_cache_tag('children:' . $parent);
    return \Bot_aicms\Pages::children($parent, $limit);
}

/** CSRF field of the admin for a form on an admin page of a module (see ModuleAdmin). Put it inside the <form>. */
function ba_admin_csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . ba_e(\Bot_aicms\Auth::csrf()) . '">';
}

/**
 * Hidden form fields for a form that a module posts to its own route (see ModuleRoutes): the signed fill-time token the core checks
 * on every POST to a module address. Put it inside the <form>; the page of the module is never cached.
 */
function ba_module_form_fields(): string
{
    return '<input type="hidden" name="token" value="' . ba_e(\Bot_aicms\AntiSpam::issueToken()) . '">';
}
