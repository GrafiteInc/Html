<?php

namespace Tests\Unit;

use Grafite\Html\Tags\Tilt;
use Tests\TestCase;

class TiltTest extends TestCase
{
    public function test_html_rendering()
    {
        $html = Tilt::make()->id('card')->content('<p>Hi</p>')->render();

        $this->assertStringContainsString('id="card"', $html);
        $this->assertStringContainsString('tilt-container', $html);
        $this->assertStringContainsString('<p>Hi</p>', $html);
    }

    public function test_js_uses_defaults_when_options_are_not_set()
    {
        Tilt::make()->id('card')->render();

        $js = Tilt::js();

        $this->assertStringContainsString('glare: false,', $js);
        $this->assertStringContainsString('startX: 20,', $js);
        $this->assertStringContainsString('startY: -20', $js);
    }

    public function test_js_uses_custom_options()
    {
        Tilt::make()->id('card')->glare('true')->startX(5)->startY(10)->render();

        $js = Tilt::js();

        $this->assertStringContainsString('glare: true,', $js);
        $this->assertStringContainsString('startX: 5,', $js);
        $this->assertStringContainsString('startY: 10', $js);
    }
}
