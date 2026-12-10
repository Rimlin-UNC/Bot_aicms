<?php
declare(strict_types=1);

use Bot_aicms\{Api, BlockEditor, Pages, Queue, Revisions, Renderer, SchemaValidator, Search, ValidationException};

/** Вёрстка блока на самой странице: width, align, min_height, bg, hide (см. SchemaValidator::layoutSpec). */
final class BlockLayoutTest extends TestCase
{
    /** @param array<string,mixed> $layout */
    private function setLayout(string $slug, string $blockId, array $layout): array
    {
        return Queue::submit($this->admin(), 'update_block_layout', ['slug' => $slug, 'block_id' => $blockId, 'layout' => $layout]);
    }

    /** @return array<string,mixed> */
    private function block(string $slug, string $blockId): array
    {
        foreach (Pages::doc($slug)['blocks'] as $block) {
            if ($block['id'] === $blockId) {
                return $block;
            }
        }
        throw new AssertionError("block {$blockId} is not on {$slug}");
    }

    public function testLayoutIsStoredNormalizedAndRejected(): void
    {
        $this->freshSite();
        $this->createPage('p', ['blocks' => [
            ['id' => 'a', 'type' => 'hero', 'data' => ['h1' => 'A'], 'layout' => ['width' => '50', 'align' => 'center', 'min_height' => '480']],
        ]]);
        $layout = $this->block('p', 'a')['layout'];
        $this->assertSame(['width' => '50', 'align' => 'center', 'min_height' => '480'], $layout, 'kept as written');

        // Values that are the default are dropped: no key at all means no wrapper for a visitor.
        $this->createPage('plain', ['blocks' => [
            ['id' => 'a', 'type' => 'hero', 'data' => ['h1' => 'A'], 'layout' => ['width' => '100', 'align' => 'left', 'min_height' => 'auto', 'bg' => 'none', 'hide' => 'never']],
        ]]);
        $this->assertTrue(!isset($this->block('plain', 'a')['layout']), 'an all-default layout is not stored');

        $doc = static fn(mixed $layout): array => ['title' => 'T', 'blocks' => [['id' => 'a', 'type' => 'hero', 'data' => ['h1' => 'A'], 'layout' => $layout]]];
        $this->assertThrows(ValidationException::class, fn() => SchemaValidator::document($doc(['color' => 'red'])), 'unknown layout key');
        $this->assertThrows(ValidationException::class, fn() => SchemaValidator::document($doc(['width' => '49'])), 'width must be one of');
        $this->assertThrows(ValidationException::class, fn() => SchemaValidator::document($doc(['min_height' => '500'])), 'min_height must be one of');
        $this->assertThrows(ValidationException::class, fn() => SchemaValidator::document($doc(['hide' => 'tablet'])), 'hide must be one of');
        $this->assertThrows(ValidationException::class, fn() => SchemaValidator::document($doc('50')), 'layout must be an object');
    }

    public function testUpdateBlockLayoutThroughTheQueue(): void
    {
        $this->freshSite();
        $this->createPage('p', ['blocks' => [
            ['id' => 'a', 'type' => 'hero', 'data' => ['h1' => 'A']],
            ['id' => 'b', 'type' => 'hero', 'data' => ['h1' => 'B']],
        ]]);
        $r = $this->setLayout('p', 'a', ['width' => '50', 'min_height' => '640', 'bg' => 'surface']);
        $this->assertTrue($r['changed'], 'a real change writes a revision');
        $this->assertSame(['width' => '50', 'min_height' => '640', 'bg' => 'surface'], $this->block('p', 'a')['layout']);
        $this->assertSame([], $this->block('p', 'b')['layout'] ?? [], 'the other block is untouched');
        $this->assertContains('Вёрстка блока a', (string)Revisions::history('p')[0]['action_desc']);

        // Пустой объект снимает вёрстку.
        $r = $this->setLayout('p', 'a', []);
        $this->assertTrue($r['changed'], 'clearing a layout is a change too');
        $this->assertTrue(!isset($this->block('p', 'a')['layout']), 'the key is gone');
        $r = $this->setLayout('p', 'a', []);
        $this->assertTrue(!$r['changed'], 'clearing twice changes nothing');

        // Неверное значение не пишется.
        $this->assertThrows(ValidationException::class, fn() => $this->setLayout('p', 'a', ['width' => '49']), 'width must be one of');
        $this->assertTrue(!isset($this->block('p', 'a')['layout']), 'a rejected value leaves the block alone');
        $this->assertThrows(\Bot_aicms\NotFoundException::class, fn() => $this->setLayout('p', 'zzz', ['width' => '50']), 'zzz');
    }

    public function testLayoutLivesThroughOtherBlockOperations(): void
    {
        $this->freshSite();
        $this->createPage('p', ['blocks' => [
            ['id' => 'a', 'type' => 'hero', 'data' => ['h1' => 'A']],
            ['id' => 'b', 'type' => 'hero', 'data' => ['h1' => 'B']],
        ]]);
        $this->setLayout('p', 'a', ['width' => '33', 'align' => 'right']);
        Queue::submit($this->admin(), 'update_block_field', ['slug' => 'p', 'block_id' => 'a', 'field_path' => 'h1', 'value' => 'A2']);
        $this->assertSame(['width' => '33', 'align' => 'right'], $this->block('p', 'a')['layout'], 'a text edit keeps the layout');
        Queue::submit($this->admin(), 'move_block', ['slug' => 'p', 'block_id' => 'a', 'after' => 'b']);
        $this->assertSame(['width' => '33', 'align' => 'right'], $this->block('p', 'a')['layout'], 'a move keeps the layout');
        $copy = Queue::submit($this->admin(), 'duplicate_block', ['slug' => 'p', 'block_id' => 'a']);
        $this->assertSame(['width' => '33', 'align' => 'right'], $this->block('p', $copy['block_id'])['layout'], 'a copy takes the layout with it');
        // Админская форма присылает страницу целиком (update_page): вёрстка доезжает и обратно.
        $doc = Pages::doc('p');
        Queue::submit($this->admin(), 'update_page', ['slug' => 'p', 'fields' => ['blocks' => $doc['blocks']]]);
        $this->assertSame(['width' => '33', 'align' => 'right'], $this->block('p', 'a')['layout'], 'a whole-page save keeps it too');
    }

    public function testRendererWrapsOnlyBlocksWithLayout(): void
    {
        $this->freshSite();
        $this->createPage('p', ['blocks' => [
            ['id' => 'a', 'type' => 'hero', 'data' => ['h1' => 'A'], 'layout' => ['width' => '50', 'align' => 'center']],
            ['id' => 'b', 'type' => 'hero', 'data' => ['h1' => 'B']],
        ]]);
        $view = Renderer::renderSlug('p', false)['html'];
        $this->assertContains('<div class="ba-lay ba-box ba-w-50 ba-al-center">', $view, 'a visitor gets the wrapper with classes');
        $this->assertNotContains('data-ba-wrap', $view, 'no editor markup for a visitor');
        $this->assertContains('/assets/layout.css?v=', $view, 'the stylesheet comes with the layout');
        $this->assertNotContains('class="ba-lay', substr($view, strpos($view, '<section', (int)strpos($view, 'ba-lay'))), 'the second block has no wrapper');
    }

    public function testLayoutCssComesWithEditAndWithLayout(): void
    {
        $this->freshSite();
        $this->createPage('p', ['blocks' => [['id' => 'a', 'type' => 'hero', 'data' => ['h1' => 'A']]]]);
        $plain = Renderer::renderSlug('p', false)['html'];
        $this->assertNotContains('layout.css', $plain, 'a page without layout does not load the stylesheet');
        $this->createPage('q', ['blocks' => [['id' => 'a', 'type' => 'hero', 'data' => ['h1' => 'Q'], 'layout' => ['min_height' => '480']]]]);
        $with = Renderer::renderSlug('q', false)['html'];
        $this->assertContains('/assets/layout.css?v=', $with, 'a page with layout loads it');
        $edit = Renderer::renderSlug('p', true, 'csrf-token')['html'];
        $this->assertContains('/assets/layout.css?v=', $edit, 'edit mode always loads it (the editor applies classes live)');
        $this->assertContains('<div data-ba-wrap="a" data-ba-type="hero" class="ba-lay ba-box ba-h-480">', Renderer::renderSlug('q', true, 'c')['html'], 'the edit wrapper carries the classes');
        $this->assertContains('<div data-ba-wrap="a" data-ba-type="hero">', $edit, 'a block without layout keeps the plain wrapper');
    }

    public function testPayloadCarriesLayoutAndTheAllowedValues(): void
    {
        $this->freshSite();
        $this->createPage('p', ['blocks' => [['id' => 'a', 'type' => 'hero', 'data' => ['h1' => 'A'], 'layout' => ['width' => '66']]]]);
        $html = Renderer::renderSlug('p', true, 'csrf-token')['html'];
        $start = strpos($html, 'id="ba-editor-data"');
        $json = substr($html, $start, strpos($html, '</script>', $start) - $start);
        $this->assertContains('"layout":{"width":"66"}', $json, 'the editor sees the layout of the block');
        $this->assertContains('"width":["100","75","66","50","33","25"]', $json, 'and the values the panel may offer');
        $this->assertContains('"min_height":["auto","120"', $json, 'the height scale comes from the server too');
    }

    public function testLayoutClassesMatchTheCssFile(): void
    {
        $this->assertSame('', BlockEditor::layoutClasses([]));
        $this->assertSame('ba-lay ba-box ba-w-50', BlockEditor::layoutClasses(['width' => '50']));
        $this->assertSame('ba-lay ba-box ba-w-33 ba-al-right', BlockEditor::layoutClasses(['width' => '33', 'align' => 'right']));
        $this->assertSame('ba-lay ba-box ba-h-screen', BlockEditor::layoutClasses(['min_height' => 'screen']));
        $this->assertSame('ba-lay ba-box ba-h-480 ba-bg-dark', BlockEditor::layoutClasses(['min_height' => '480', 'bg' => 'dark']));
        $this->assertSame('ba-lay ba-hide-mobile', BlockEditor::layoutClasses(['hide' => 'mobile']), 'hide alone needs no box');
        $this->assertSame('ba-lay', BlockEditor::layoutClasses(['align' => 'center']), 'align without width changes nothing');
        $css = (string)file_get_contents(dirname(__DIR__) . '/assets/layout.css');
        foreach (['ba-w-25', 'ba-w-33', 'ba-w-50', 'ba-w-66', 'ba-w-75', 'ba-al-center', 'ba-al-right', 'ba-h-screen', 'ba-bg-surface', 'ba-bg-dark', 'ba-bg-accent', 'ba-hide-mobile', 'ba-hide-desktop', 'ba-lay.ba-box'] as $class) {
            $this->assertContains($class, $css, "layout.css knows {$class}");
        }
        foreach (range(120, 1200, 40) as $px) {
            $this->assertContains(".ba-h-{$px} ", $css, "layout.css knows .ba-h-{$px}");
        }
    }

    public function testLayoutStaysOutOfTheSearchIndex(): void
    {
        $this->freshSite();
        $this->createPage('p', ['title' => 'Про барсуков', 'blocks' => [
            ['id' => 'a', 'type' => 'hero', 'data' => ['h1' => 'Барсук'], 'layout' => ['bg' => 'accent', 'hide' => 'mobile']],
        ]]);
        $this->assertSame(['p'], array_column(Search::query('барсук'), 'slug'), 'the visible text is found');
        $this->assertSame([], array_column(Search::query('accent'), 'slug'), 'the background value is not a word of the page');
        $this->assertSame([], array_column(Search::query('mobile'), 'slug'), 'and neither is the visibility setting');
    }

    public function testAgentToolUpdatesLayout(): void
    {
        $this->freshSite();
        $this->createPage('p', ['blocks' => [['id' => 'a', 'type' => 'hero', 'data' => ['h1' => 'A']]]]);
        $tools = array_column(Api::tools($this->admin()), 'name');
        $this->assertTrue(in_array('update_block_layout', $tools, true), 'the tool is offered to an agent');
        $result = Api::call($this->admin(), 'update_block_layout', ['slug' => 'p', 'block_id' => 'a', 'layout' => ['width' => '50', 'hide' => 'desktop']]);
        $this->assertTrue($result['changed']);
        $this->assertSame(['width' => '50', 'hide' => 'desktop'], $this->block('p', 'a')['layout']);
        $structure = Api::call($this->admin(), 'get_site_structure', []);
        $this->assertSame(['100', '75', '66', '50', '33', '25'], $structure['layout']['width'], 'the structure lists what an agent may set');
        $this->assertThrows(ValidationException::class, fn() => Api::call($this->admin(), 'update_block_layout', ['slug' => 'p', 'block_id' => 'a', 'layout' => ['width' => 50]]), 'must be one of');
    }
}
