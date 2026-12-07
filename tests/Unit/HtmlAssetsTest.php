<?php

namespace Tests\Unit;

use Grafite\Html\HtmlAssets;
use Tests\ComponentTestCase;

class HtmlAssetsTest extends ComponentTestCase
{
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
}
