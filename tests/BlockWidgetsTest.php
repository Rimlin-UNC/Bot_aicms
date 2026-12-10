<?php
declare(strict_types=1);

use Bot_aicms\{Api, BlockEditor, Content, Database, Pages, Queue, Renderer, SchemaValidator, Theme, ValidationException};

/**
 * Библиотека блоков и меню с подпунктами: 14 новых типов темы, вендор-библиотеки (Swiper, GLightbox,
 * CountUp, Lucide), картинка фона в вёрстке, выпадающее меню и CSP для видео.
 */
final class BlockWidgetsTest extends TestCase
{
    private const NEW_TYPES = ['buttons', 'slider', 'gallery', 'video', 'tabs', 'form', 'stats', 'pricing', 'testimonials', 'team', 'marquee', 'divider', 'icon', 'map'];

    /** @param array<string,mixed> $layout */
    private function setLayout(string $slug, string $blockId, array $layout): array
    {
        return Queue::submit($this->admin(), 'update_block_layout', ['slug' => $slug, 'block_id' => $blockId, 'layout' => $layout]);
    }

    public function testEveryThemeBlockHasTemplateAndPreview(): void
    {
        $this->freshSite();
        $blocks = Theme::blocks('default');
        foreach (self::NEW_TYPES as $type) {
            $this->assertTrue(isset($blocks[$type]), "theme.json declares {$type}");
        }
        foreach ($blocks as $type => $schema) {
            $this->assertTrue(is_file(dirname(__DIR__) . "/themes/default/blocks/{$type}.php"), "{$type} has a template");
            if (isset($schema['preview'])) {
                $this->assertTrue(is_file(dirname(__DIR__) . '/themes/default/' . $schema['preview']), "{$type} has its preview");
            }
        }
        $types = Api::call($this->admin(), 'get_site_structure', [])['block_types'];
        $this->assertTrue(isset($types['slider']['title'], $types['form']['title'], $types['pricing']['title']), 'the agent sees the new types with their titles');
    }

    public function testRepresentativeBlocksRenderForAVisitor(): void
    {
        $this->freshSite();
        $this->createPage('p', ['blocks' => [
            ['id' => 'btn', 'type' => 'buttons', 'data' => ['heading' => 'Действия', 'align' => 'center', 'items' => [
                ['label' => 'Позвонить', 'url' => 'tel:+70000000000', 'style' => 'primary', 'icon' => 'phone'],
                ['label' => 'Написать', 'url' => '/contacts', 'style' => 'secondary', 'icon' => 'mail'],
            ]]],
            ['id' => 'tab', 'type' => 'tabs', 'data' => ['items' => [
                ['title' => 'Первое', 'content' => 'Содержимое первого'],
                ['title' => 'Второе', 'content' => 'Содержимое второго'],
            ]]],
            ['id' => 'st', 'type' => 'stats', 'data' => ['items' => [['value' => 1000000, 'suffix' => '+', 'label' => 'Клиентов']]]],
            ['id' => 'mar', 'type' => 'marquee', 'data' => ['text' => 'Ремонт · Дизайн', 'speed' => 'slow']],
            ['id' => 'ico', 'type' => 'icon', 'data' => ['icon' => 'sparkles', 'size' => 'l', 'color' => 'accent']],
            ['id' => 'div', 'type' => 'divider', 'data' => ['style' => 'dots']],
            ['id' => 'pr', 'type' => 'pricing', 'data' => ['items' => [[
                'name' => 'Базовый', 'price' => '1 990 ₽', 'period' => 'в месяц', 'features' => "Одно\nДва",
                'highlight' => true, 'button_text' => 'Выбрать', 'button_url' => '/order',
            ]]]],
        ]]);
        $view = Renderer::renderSlug('p', false)['html'];
        $this->assertContains('btn-row align-center size-m', $view, 'buttons row');
        $this->assertContains('btn btn-secondary', $view, 'a button style');
        $this->assertContains('sprite.svg#phone', $view, 'an icon from the sprite');
        $this->assertContains('data-ba-tabs', $view, 'tabs root');
        $this->assertContains('role="tablist"', $view, 'tabs are accessible');
        $this->assertContains('data-count="1000000"', $view, 'the counter carries its target');
        $this->assertContains('1 000 000', $view, 'and shows the formatted number');
        $this->assertContains('marquee-track', $view, 'the marquee');
        $this->assertContains('marquee-slow', $view, 'its speed');
        $this->assertContains('sprite.svg#sparkles', $view, 'the icon block');
        $this->assertContains('ba-divider div-dots', $view, 'the divider');
        $this->assertContains('price-card price-hot', $view, 'the highlighted tariff');
        $this->assertContains('<li>Одно</li>', $view, 'features as a list');
        $this->assertNotContains('data-ba-wrap', $view, 'no editor markup for a visitor');
    }

    public function testVendorScriptsComeOnlyForVisitorsAndOnlyWithTheirBlocks(): void
    {
        $this->freshSite();
        $this->createPage('rich', ['blocks' => [
            ['id' => 's', 'type' => 'slider', 'data' => ['items' => [['title' => 'A'], ['title' => 'B']]]],
            ['id' => 'g', 'type' => 'gallery', 'data' => ['images' => [['src' => '/assets/uploads/a.jpg', 'alt' => 'A']]]],
            ['id' => 'n', 'type' => 'stats', 'data' => ['items' => [['value' => 5, 'label' => 'Лет']]]],
        ]]);
        $view = Renderer::renderSlug('rich', false)['html'];
        foreach (['swiper-bundle.min.css', 'swiper-bundle.min.js', 'glightbox.min.css', 'glightbox.min.js', 'countUp.umd.js'] as $file) {
            $this->assertContains($file, $view, "a page with widgets loads {$file}");
        }
        $this->assertTrue(strpos($view, 'swiper-bundle.min.js') < strpos($view, '/assets/app.js'), 'the library loads before app.js');
        $edit = Renderer::renderSlug('rich', true, 'csrf-token')['html'];
        foreach (['swiper-bundle', 'glightbox', 'countUp'] as $lib) {
            $this->assertNotContains($lib, $edit, 'edit mode stays on plain markup');
        }
        $this->assertContains('data-ba-slider', $edit, 'the slider markup is still there');

        $this->createPage('plain', ['blocks' => [['id' => 'a', 'type' => 'hero', 'data' => ['h1' => 'A']]]]);
        $plain = Renderer::renderSlug('plain', false)['html'];
        $this->assertNotContains('swiper', $plain, 'a page without widgets loads no libraries');
        $this->assertNotContains('glightbox', $plain, 'no lightbox either');
    }

    public function testVideoAndMapEmbeds(): void
    {
        $this->freshSite();
        $this->createPage('p', ['blocks' => [
            ['id' => 'yt', 'type' => 'video', 'data' => ['provider' => 'youtube', 'url' => 'https://youtu.be/dQw4w9WgXcQ', 'title' => 'Наш фильм']],
            ['id' => 'vm', 'type' => 'video', 'data' => ['provider' => 'vimeo', 'url' => 'https://vimeo.com/123456789']],
            ['id' => 'cu', 'type' => 'video', 'data' => ['provider' => 'embed', 'url' => 'https://example.com/video']],
            ['id' => 'bad', 'type' => 'video', 'data' => ['provider' => 'youtube', 'url' => 'https://example.com/video']],
            ['id' => 'map', 'type' => 'map', 'data' => ['embed_url' => 'https://www.openstreetmap.org/export/embed.html?bbox=30,59,31,60', 'height' => '320', 'caption' => 'Офис на карте']],
        ]]);
        $view = Renderer::renderSlug('p', false)['html'];
        $this->assertContains('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $view, 'youtube through nocookie');
        $this->assertContains('https://player.vimeo.com/video/123456789', $view, 'vimeo player');
        $this->assertContains('iframe src="https://example.com/video"', $view, 'a custom player passes through (CSP judges the host)');
        $this->assertContains('openstreetmap.org/export/embed.html', $view, 'the map');
        $this->assertContains('map-h-320', $view, 'its height class');
        $this->assertContains('Офис на карте', $view, 'the caption');
        $this->assertSame(1, substr_count($view, 'youtube-nocookie'), 'an unrecognised link adds no second player');

        $edit = Renderer::renderSlug('p', true, 'csrf-token')['html'];
        $this->assertContains('Ссылка на видео не распознана', $edit, 'edit mode explains a bad link');

        $csp = '';
        foreach ((array)include dirname(__DIR__) . '/core/security-headers.php' as $key => $value) {
            if ($key === 'Content-Security-Policy') {
                $csp = (string)$value;
            }
        }
        $this->assertContains('https://www.youtube-nocookie.com', $csp, 'CSP lets nocookie in');
        $this->assertContains('https://player.vimeo.com', $csp, 'CSP lets vimeo in');
        $this->assertContains('https://www.openstreetmap.org/export/embed.html', $csp, 'and keeps the maps');
        $this->assertContains("default-src 'self'", $csp, 'the base policy is unchanged');
    }

    public function testFormBlockRendersConfigurableFields(): void
    {
        $this->freshSite();
        $this->createPage('p', ['blocks' => [
            ['id' => 'f', 'type' => 'form', 'data' => [
                'heading' => 'Оставьте заявку',
                'fields' => [
                    ['label' => 'Имя', 'type' => 'text', 'required' => true],
                    ['label' => 'Почта', 'type' => 'email', 'required' => false],
                    ['label' => 'Город', 'type' => 'select', 'options' => "Москва\nСанкт-Петербург"],
                    ['label' => 'Комментарий', 'type' => 'textarea'],
                ],
                'button_text' => 'Отправить',
                'consent' => true,
                'consent_text' => 'Согласен на обработку данных',
            ]],
        ]]);
        $view = Renderer::renderSlug('p', false)['html'];
        $this->assertContains('action="/_/lead"', $view, 'the lead endpoint');
        $this->assertContains('data-label="Имя"', $view, 'a field carries its label for the message');
        $this->assertContains('type="email"', $view, 'the email input');
        $this->assertContains('name="f2"', $view, 'fields get safe names');
        $this->assertContains('<option value="Москва">Москва</option>', $view, 'select options');
        $this->assertContains('name="consent"', $view, 'the consent checkbox');
        $this->assertContains('Согласен на обработку данных', $view, 'with its text');
        $this->assertContains('name="website_hp"', $view, 'the honeypot');
        $this->assertContains('required', $view, 'required fields ask first');
    }

    public function testLayoutTakesAPictureLayersAndAnimation(): void
    {
        $this->freshSite();
        $this->createPage('p', ['blocks' => [['id' => 'a', 'type' => 'hero', 'data' => ['h1' => 'A']]]]);
        $r = $this->setLayout('p', 'a', [
            'bg_image' => '/assets/uploads/bg.jpg', 'scrim' => 'dark', 'pad' => 'large', 'animate' => 'rise',
        ]);
        $this->assertTrue($r['changed']);
        $this->assertSame(
            ['bg_image' => '/assets/uploads/bg.jpg', 'scrim' => 'dark', 'pad' => 'large', 'animate' => 'rise'],
            Pages::doc('p')['blocks'][0]['layout']
        );

        $view = Renderer::renderSlug('p', false)['html'];
        $this->assertContains('<img class="ba-bgimg" src="/assets/uploads/bg.jpg"', $view, 'the picture layer');
        $this->assertContains('<span class="ba-scrim ba-scrim-dark"', $view, 'the scrim over it');
        $this->assertContains('<div class="ba-lay ba-box ba-hasimg ba-scrim-dark ba-p-large ba-anim-rise">', $view, 'wrapper classes in server order');
        $this->assertContains('ba-p-large .section', (string)file_get_contents(dirname(__DIR__) . '/assets/layout.css'), 'layout.css knows the padding');
        $this->assertContains('.ba-anim-rise', (string)file_get_contents(dirname(__DIR__) . '/assets/layout.css'), 'and the animation');
        $edit = Renderer::renderSlug('p', true, 'csrf-token')['html'];
        $this->assertContains('<div data-ba-wrap="a" data-ba-type="hero" class="ba-lay ba-box ba-hasimg ba-scrim-dark ba-p-large ba-anim-rise">', $edit, 'the edit wrapper carries the layers');
        $this->assertContains('<img class="ba-bgimg"', $edit, 'and the picture');

        // Defaults are dropped; bad pictures and unknown keys are rejected.
        $this->setLayout('p', 'a', ['scrim' => 'none', 'pad' => 'normal', 'animate' => 'none']);
        $this->assertTrue(!isset(Pages::doc('p')['blocks'][0]['layout']), 'an all-default layout is dropped, picture included');
        $doc = static fn(mixed $image): array => ['title' => 'T', 'blocks' => [['id' => 'a', 'type' => 'hero', 'data' => ['h1' => 'A'], 'layout' => ['bg_image' => $image]]]];
        $this->assertThrows(ValidationException::class, fn() => SchemaValidator::document($doc('javascript:alert(1)')), 'bg_image');
        $this->assertThrows(ValidationException::class, fn() => SchemaValidator::document($doc('/a/../../etc/passwd')), 'bg_image');
        $this->assertThrows(ValidationException::class, fn() => SchemaValidator::document($doc(['x' => 1])), 'bg_image must be a string');
        SchemaValidator::document($doc('https://cdn.example.com/bg.jpg')); // valid: no exception
        $err = [];
        $this->assertSame([], SchemaValidator::layout(['scrim' => 'none', 'pad' => 'normal', 'animate' => 'none'], 'layout', $err), 'all-default is empty');
        $this->assertSame([], $err);
    }

    public function testLayoutSpecAndToolsCarryTheNewValues(): void
    {
        $this->freshSite();
        $spec = SchemaValidator::layoutSpec();
        $this->assertSame(['none', 'dark', 'light'], $spec['scrim']);
        $this->assertSame(['none', 'small', 'normal', 'large'], $spec['pad']);
        $this->assertSame(['none', 'fade', 'rise', 'zoom'], $spec['animate']);
        $structure = Api::call($this->admin(), 'get_site_structure', []);
        $this->assertSame(['none', 'small', 'normal', 'large'], $structure['layout']['pad'], 'the structure lists the padding scale');
        $tool = array_column(Api::tools($this->admin()), 'description', 'name');
        $this->assertContains('bg_image', $tool['update_block_layout'], 'the tool documents the picture');
        $this->assertContains('children', $tool['set_menu'], 'and the submenu');

        $this->createPage('p', ['blocks' => [['id' => 'a', 'type' => 'hero', 'data' => ['h1' => 'A']]]]);
        $result = Api::call($this->admin(), 'update_block_layout', ['slug' => 'p', 'block_id' => 'a', 'layout' => ['pad' => 'small', 'animate' => 'fade']]);
        $this->assertTrue($result['changed']);
        $this->assertSame('ba-lay ba-box ba-p-small ba-anim-fade', BlockEditor::layoutClasses(['pad' => 'small', 'animate' => 'fade']));
    }

    public function testMenuGetsADropdownAndRenameKeepsItsAddresses(): void
    {
        $this->freshSite();
        $this->createPage('services', ['title' => 'Услуги']);
        $this->createPage('remont', ['title' => 'Ремонт']);
        $r = Queue::submit($this->admin(), 'set_menu', ['name' => 'header', 'items' => [
            ['title' => 'Главная', 'url' => '/'],
            ['title' => 'Услуги', 'url' => '/services', 'children' => [
                ['title' => 'Ремонт', 'url' => '/remont'],
                ['title' => 'Дизайн', 'url' => '/services#design'],
            ]],
        ]]);
        $this->assertTrue($r['changed']);
        $view = Renderer::renderSlug('services', false)['html'];
        $this->assertContains('nav-item has-kids', $view, 'the parent is a dropdown');
        $this->assertContains('class="submenu"', $view, 'with a submenu');
        $this->assertContains('aria-haspopup="true"', $view, 'and the aria state');
        $this->assertContains('<a href="/remont">Ремонт</a>', $view, 'the child link');
        $this->assertContains('nav-caret', $view, 'the caret');
        $edit = Renderer::renderSlug('services', true, 'csrf-token')['html'];
        $this->assertContains('nav-item has-kids', $edit, 'edit mode shows it too');

        // Ошибки: больше восьми, плохой адрес.
        $tooMany = array_map(fn(int $i): array => ['title' => "K{$i}", 'url' => '/k' . $i], range(1, 9));
        $this->assertThrows(ValidationException::class, fn() => Queue::submit($this->admin(), 'set_menu', ['name' => 'header', 'items' => [['title' => 'X', 'url' => '/x', 'children' => $tooMany]]]), 'children');
        $this->assertThrows(ValidationException::class, fn() => Queue::submit($this->admin(), 'set_menu', ['name' => 'header', 'items' => [['title' => 'X', 'url' => '/x', 'children' => [['title' => 'Y', 'url' => 'javascript:alert(1)']]]]]), 'children[0].url');

        // Смена адреса страницы правит и подпункты.
        Queue::submit($this->admin(), 'rename_page', ['slug' => 'remont', 'new_slug' => 'remont-kvartir']);
        $items = json_decode((string)Database::value('SELECT items_json FROM menus WHERE name = ?', ['header']), true);
        $this->assertSame('/remont-kvartir', $items[1]['children'][0]['url'], 'the child followed the page');
        $this->assertSame('/services', $items[1]['url'], 'other links stay');
    }

    public function testVendorLibrariesAndSpriteAreInPlace(): void
    {
        $root = dirname(__DIR__);
        $files = [
            'assets/vendor/swiper/swiper-bundle.min.css', 'assets/vendor/swiper/swiper-bundle.min.js', 'assets/vendor/swiper/LICENSE',
            'assets/vendor/glightbox/glightbox.min.css', 'assets/vendor/glightbox/glightbox.min.js', 'assets/vendor/glightbox/LICENSE',
            'assets/vendor/countup/countUp.umd.js', 'assets/vendor/countup/LICENSE',
            'assets/vendor/lucide/sprite.svg', 'assets/vendor/lucide/LICENSE',
        ];
        foreach ($files as $file) {
            $this->assertTrue(is_file($root . '/' . $file), "{$file} exists");
        }
        $sprite = (string)file_get_contents($root . '/assets/vendor/lucide/sprite.svg');
        $this->assertContains('<symbol id="sparkles"', $sprite, 'symbols keep their ids');
        $this->assertContains('stroke="currentColor"', $sprite, 'and carry stroke attributes for <use>');
        // Каждое значение enum-поля icon в theme.json есть в спрайте.
        $walk = function (array $fields) use (&$walk, $sprite): void {
            foreach ($fields as $name => $spec) {
                if (($spec['type'] ?? '') === 'enum' && $name === 'icon') {
                    foreach ($spec['values'] as $value) {
                        if ($value !== 'none') {
                            $this->assertContains('id="' . $value . '"', $sprite, "sprite has {$value}");
                        }
                    }
                }
                if (($spec['type'] ?? '') === 'list') {
                    $walk((array)$spec['of']);
                }
            }
        };
        foreach (Theme::blocks('default') as $schema) {
            $walk((array)$schema['fields']);
        }
    }

    public function testNewTypesAreOfferedInTheEditorPayload(): void
    {
        $this->freshSite();
        $this->createPage('p', ['blocks' => [['id' => 'a', 'type' => 'hero', 'data' => ['h1' => 'A']]]]);
        $html = Renderer::renderSlug('p', true, 'csrf-token')['html'];
        $start = strpos($html, 'id="ba-editor-data"');
        $json = substr($html, $start, strpos($html, '</script>', $start) - $start);
        foreach (self::NEW_TYPES as $type) {
            $this->assertContains('{"type":"' . $type . '"', $json, "the palette offers {$type}");
        }
        $this->assertContains('"scrim":["none","dark","light"]', $json, 'the layout panel gets the scrim values');
        $this->assertContains('"animate":["none","fade","rise","zoom"]', $json, 'and the animations');
    }

    public function testCustomFormFieldsReachTheMessage(): void
    {
        // app.js собирает неизвестные поля формы в сообщение заявки: проверяем, что разметка несёт подписи.
        $this->freshSite();
        $js = (string)file_get_contents(dirname(__DIR__) . '/assets/app.js');
        $this->assertContains("var known = ['name', 'phone', 'message', 'consent', 'token', 'website_hp', 'page']", $js, 'the whitelist of direct fields');
        $this->assertContains('extra.push', $js, 'extra fields become lines');
        $this->assertContains("body.message = (body.message ? body.message + '\\n' : '') + extra.join('\\n')", $js, 'appended to the message');
        $this->assertContains('dataset.label', $js, 'read from the field label');
    }

    /** Калькулятор: сумма считается на сервере (видна и без JS), app.js пересчитывает её на каждый ввод. */
    public function testCalculatorBlockAddsUpAndKeepsItsMarkup(): void
    {
        $this->freshSite();
        $this->createPage('calc', ['blocks' => [
            ['id' => 'calc', 'type' => 'calculator', 'data' => [
                'heading' => 'Рассчитайте стоимость за 30 секунд',
                'subtitle' => 'Подберите параметры и получите предварительную стоимость.',
                'area_default' => 100, 'area_min' => 40, 'area_max' => 180,
                'rate_default' => 1,
                'rates' => [
                    ['label' => 'СИП 100 мм', 'price' => 13000],
                    ['label' => 'СИП 150 мм', 'price' => 16000],
                ],
                'services' => [
                    ['name' => 'Фундамент', 'price' => 3000, 'on' => true],
                    ['name' => 'Сборка дома', 'price' => 5000, 'on' => true],
                    ['name' => 'Кровля', 'price' => 4000, 'on' => true],
                    ['name' => 'Дизайн интерьера', 'price' => 2000, 'on' => false],
                ],
                'note' => '* Окончательная стоимость определяется после замера.',
                'cta_text' => 'Получить точный расчёт', 'cta_url' => '#contacts',
            ]],
        ]]);
        $view = Renderer::renderSlug('calc', false)['html'];
        $this->assertContains('data-ba-calc', $view, 'the calculator root');
        $this->assertContains('data-calc-area', $view, 'the area slider');
        $this->assertContains('value="100"', $view, 'opened on the default area');
        $this->assertContains('data-calc-total', $view, 'the sum has its hook');
        $this->assertContains('2 800 000', $view, 'server-side total: 100 × (16000 + 3000 + 5000 + 4000)');
        $this->assertContains('Домокомплект (100 м² × СИП 150 мм)', $view, 'rate_default picks the second thickness');
        $this->assertContains('>СИП 150 мм</span>', $view, 'its label');
        $this->assertContains('data-name="Кровля"', $view, 'a default-checked service');
        $this->assertContains('data-name="Дизайн интерьера"', $view, 'an optional service');
        $this->assertContains('Получить точный расчёт', $view, 'the call to action');
        $this->assertContains('* Окончательная стоимость определяется после замера.', $view, 'the note');
        $this->assertNotContains('data-ba-wrap', $view, 'no editor markup for a visitor');
        $app = (string)file_get_contents(dirname(__DIR__) . '/assets/app.js');
        $this->assertTrue(str_contains($app, 'data-ba-calc'), 'app.js wires the recompute');
        $this->assertTrue(str_contains($app, 'input[type="checkbox"]:checked'), 'checked services are summed');
        $types = Api::call($this->admin(), 'get_site_structure', [])['block_types'];
        $this->assertTrue(isset($types['calculator']), 'the agent sees the calculator type');
    }
}
