<?php

namespace Tests\Unit\Components;

use Closure;
use Grafite\Html\Components\Alert;
use Grafite\Html\Components\Concerns\RendersHtmlString;
use Grafite\Html\Components\NavLink;
use Grafite\Html\Tags\HtmlTagComponent;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\View\Component;
use ReflectionClass;
use Tests\ComponentTestCase;

/**
 * A global component whose template carries data straight into the output,
 * the way an app's own <x-html-tag> components do.
 */
class BladeSafeGlobalComponent extends HtmlTagComponent
{
    public static function template()
    {
        return '<div class="global">'.e(static::$data['value'] ?? '').'</div>';
    }
}

/**
 * A Blade component whose render() returns a string, or a closure that
 * returns a string, has that string compiled as a Blade template, so a saved
 * value of {{ 7 * 191 }} would render as 1337.
 */
class BladeCompilationTest extends ComponentTestCase
{
    public const PAYLOAD = '{{ 7 * 191 }}';

    protected function assertNotCompiled(string $html): void
    {
        $this->assertStringNotContainsString('1337', $html);
        $this->assertStringContainsString('7 * 191', $html);
    }

    public function test_string_rendering_component_does_not_compile_its_output()
    {
        $html = (string) $this->blade('<x-html-alert :text="$payload" />', [
            'payload' => self::PAYLOAD,
        ]);

        $this->assertNotCompiled($html);
    }

    public function test_badge_does_not_compile_its_output()
    {
        $html = (string) $this->blade('<x-html-badge :name="$payload" status="ok" color="green" theme="flat" />', [
            'payload' => self::PAYLOAD,
        ]);

        $this->assertNotCompiled($html);
    }

    public function test_closure_rendering_component_does_not_compile_its_slot()
    {
        $html = (string) $this->blade('<x-html-card title="Card">{{ $payload }}</x-html-card>', [
            'payload' => self::PAYLOAD,
        ]);

        $this->assertNotCompiled($html);
    }

    public function test_illuminate_component_does_not_compile_its_slot()
    {
        $html = (string) $this->blade('<x-html-list-group-item href="/item">{{ $payload }}</x-html-list-group-item>', [
            'payload' => self::PAYLOAD,
        ]);

        $this->assertNotCompiled($html);
    }

    public function test_nav_link_does_not_compile_its_slot()
    {
        $html = (string) $this->blade('<x-html-nav-link href="/item">{{ $payload }}</x-html-nav-link>', [
            'payload' => self::PAYLOAD,
        ]);

        $this->assertNotCompiled($html);
    }

    public function test_global_tag_component_does_not_compile_its_output()
    {
        $html = (string) $this->blade('<x-html-tag :component="$component" :data="$data" />', [
            'component' => BladeSafeGlobalComponent::class,
            'data' => ['value' => self::PAYLOAD],
        ]);

        $this->assertNotCompiled($html);
    }

    public function test_resolve_view_returns_htmlable()
    {
        $this->assertInstanceOf(Htmlable::class, (new Alert('Hello'))->resolveView());

        $view = (new NavLink('/item', 'Item'))->resolveView();

        $this->assertInstanceOf(Closure::class, $view);
        $this->assertInstanceOf(Htmlable::class, $view(['slot' => '']));
    }

    public function test_every_component_renders_an_html_string()
    {
        $missing = [];

        foreach (glob(__DIR__.'/../../../src/Components/*.php') as $file) {
            $class = 'Grafite\\Html\\Components\\'.basename($file, '.php');
            $reflection = new ReflectionClass($class);

            if ($reflection->isAbstract() || ! $reflection->isSubclassOf(Component::class)) {
                continue;
            }

            if (! in_array(RendersHtmlString::class, $this->traitsOf($reflection), true)) {
                $missing[] = $class;
            }
        }

        $this->assertSame([], $missing, 'These components must use RendersHtmlString so Blade does not compile their output.');
    }

    protected function traitsOf(ReflectionClass $reflection): array
    {
        $traits = [];

        do {
            $traits = array_merge($traits, $reflection->getTraitNames());
        } while ($reflection = $reflection->getParentClass());

        return $traits;
    }
}
