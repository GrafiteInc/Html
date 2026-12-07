<?php

namespace Tests\Unit;

use Grafite\Html\HtmlAssets;
use Tests\ComponentTestCase;

class HtmlAssetsTest extends ComponentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        HtmlAssets::flushMinified();
    }

    protected function tearDown(): void
    {
        HtmlAssets::flushMinified();

        parent::tearDown();
    }

    protected function memo(): array
    {
        return (new \ReflectionProperty(HtmlAssets::class, 'minified'))->getValue();
    }

    public function test_assets_are_not_minified_by_default_even_in_production()
    {
        $this->app['env'] = 'production';

        $output = app(HtmlAssets::class)
            ->addStyles('.a { color: red; }')
            ->addJs('var a = 1;')
            ->render();

        $this->assertStringContainsString('.a { color: red; }', $output);
        $this->assertStringContainsString('var a = 1;', $output);
        $this->assertSame([], $this->memo());
    }

    public function test_assets_are_minified_when_enabled()
    {
        config(['html.minify-assets' => true]);

        $output = app(HtmlAssets::class)
            ->addStyles('.a { color: red; }')
            ->addJs("var  answer   =   42;\n\n  console.log( answer );")
            ->render();

        $this->assertStringContainsString('.a{color:red}', $output);
        $this->assertStringNotContainsString('.a { color: red; }', $output);
        $this->assertStringContainsString('var answer=42;console.log(answer)', $output);
    }

    public function test_minified_fragments_are_memoized_across_scopes()
    {
        config(['html.minify-assets' => true]);

        $first = app(HtmlAssets::class)->addStyles('.a { color: red; }')->render('styles');

        $this->app->forgetScopedInstances();

        $second = app(HtmlAssets::class)->addStyles('.a { color: red; }')->render('styles');

        $this->assertSame($first, $second);
        $this->assertCount(1, $this->memo());
    }

    public function test_minify_memo_is_bounded()
    {
        config(['html.minify-assets' => true]);

        $assets = app(HtmlAssets::class);

        for ($i = 0; $i <= HtmlAssets::MINIFY_MEMO_LIMIT + 10; $i++) {
            $assets->addStyles(".a{$i} { color: red; }");
        }

        $output = $assets->render('styles');

        $this->assertCount(HtmlAssets::MINIFY_MEMO_LIMIT, $this->memo());
        $this->assertStringContainsString('.a0{color:red}', $output);
    }

    public function test_empty_collections_skip_minifying_but_keep_wrappers()
    {
        config(['html.minify-assets' => true]);

        $output = app(HtmlAssets::class)->addStyles('   ')->render();

        $this->assertSame([], $this->memo());
        $this->assertStringContainsString('<style', $output);
        $this->assertStringContainsString('window.HtmlJS = () => {', $output);
        $this->assertStringContainsString('window.HtmlJS();', $output);
    }

    public function test_minified_js_fragments_are_separated_by_semicolons()
    {
        config(['html.minify-assets' => true]);

        $output = app(HtmlAssets::class)
            ->addJs('var a = 1')
            ->addJs('(function () { return a; })()')
            ->render('scripts');

        $this->assertMatchesRegularExpression('/var a=1;\s*\(function/', $output);
    }

    public function test_assets_are_shared_within_a_scope()
    {
        $this->assertSame(app(HtmlAssets::class), app(HtmlAssets::class));
    }

    public function test_assets_are_fresh_after_scope_is_flushed()
    {
        $this->blade("<x-html-tag component='\Tests\Unit\TestHtmlComponent' />");

        $first = app(HtmlAssets::class);
        $this->assertNotEmpty($first->js);
        $this->assertNotEmpty($first->styles);
        $this->assertStringContainsString('console.log(', $first->render());

        // What Octane does between requests and the queue worker between jobs.
        $this->app->forgetScopedInstances();

        $second = app(HtmlAssets::class);

        $this->assertNotSame($first, $second);
        $this->assertSame([], $second->stylesheets);
        $this->assertSame([], $second->scripts);
        $this->assertSame([], $second->styles);
        $this->assertSame([], $second->js);
        $this->assertStringNotContainsString('console.log(', $second->render());
    }

    public function test_reset_clears_all_collected_assets()
    {
        $assets = app(HtmlAssets::class)
            ->addStylesheets(['https://example.com/app.css'])
            ->addScripts(['https://example.com/app.js'])
            ->addStyles('.a { color: red; }')
            ->addJs('console.log("a");');

        $this->assertSame($assets, $assets->reset());

        $this->assertSame([], $assets->stylesheets);
        $this->assertSame([], $assets->scripts);
        $this->assertSame([], $assets->styles);
        $this->assertSame([], $assets->js);
        $this->assertStringNotContainsString('example.com', $assets->render());
    }

    public function test_add_js_once_keeps_the_first_code_for_a_key()
    {
        $calls = 0;
        $build = function () use (&$calls) {
            $calls++;

            return 'var shared = 1;';
        };

        $output = app(HtmlAssets::class)
            ->addJsOnce('shared', $build)
            ->addJsOnce('shared', $build)
            ->addJsOnce('shared', 'var other = 2;')
            ->addJs('var instance = 3;')
            ->render('scripts');

        $this->assertSame(1, $calls);
        $this->assertSame(1, substr_count($output, 'var shared = 1;'));
        $this->assertStringNotContainsString('var other = 2;', $output);
        $this->assertStringContainsString('var instance = 3;', $output);
    }

    public function test_add_js_once_treats_a_string_as_code_not_a_callable()
    {
        $output = app(HtmlAssets::class)->addJsOnce('fn', 'phpinfo')->render('scripts');

        $this->assertStringContainsString('{ phpinfo };', $output);
    }

    public function test_add_js_once_keys_are_cleared_by_reset()
    {
        $assets = app(HtmlAssets::class)->addJsOnce('shared', 'var shared = 1;');

        $assets->reset()->addJsOnce('shared', 'var shared = 1;');

        $this->assertSame(['shared' => 'var shared = 1;'], $assets->js);
    }
}
