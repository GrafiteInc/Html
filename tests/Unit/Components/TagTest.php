<?php

namespace Tests\Unit\Components;

use Grafite\Html\Components\Tag;
use Grafite\Html\HtmlAssets;
use Grafite\Html\Tags\Alert;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\ComponentTestCase;

/**
 * Has the make()->data()->render() chain Tag calls, but is not an
 * HtmlComponent, so Tag must refuse it without ever calling it.
 */
class LookalikeTagComponent
{
    public static bool $called = false;

    public static function make()
    {
        static::$called = true;

        return new static;
    }

    public function data($data)
    {
        return $this;
    }

    public function render()
    {
        return 'side effect';
    }
}

class TagTest extends ComponentTestCase
{
    public function test_html_rendering()
    {
        $template = "<x-html-tag component='\Tests\Unit\TestHtmlComponent' />";

        $blade = (string) $this->blade($template);

        $this->assertStringContainsString('So this is a template more or less.', $blade);
        $this->assertEquals(1, count(app(HtmlAssets::class)->js));
        $this->assertEquals(1, count(app(HtmlAssets::class)->styles));
        $this->assertStringContainsString('.html-component-overlay', app(HtmlAssets::class)->styles[0]);
        $this->assertStringContainsString('console.log(', app(HtmlAssets::class)->js[0]);
    }

    public function test_built_in_tag_is_accepted()
    {
        $tag = new Tag(Alert::class);

        $this->assertSame(Alert::class, $tag->component);
    }

    public function test_lookalike_class_is_refused_without_being_called()
    {
        LookalikeTagComponent::$called = false;

        try {
            $this->blade('<x-html-tag :component="$component" />', [
                'component' => LookalikeTagComponent::class,
            ]);
            $this->fail('Expected the lookalike component to be refused.');
        } catch (\Throwable $e) {
            $this->assertInstanceOf(InvalidArgumentException::class, $e->getPrevious() ?? $e);
        }

        $this->assertFalse(LookalikeTagComponent::$called);
    }

    public static function invalidComponents(): array
    {
        return [
            'unrelated class' => [\stdClass::class],
            'lookalike class' => [LookalikeTagComponent::class],
            'missing class' => ['App\\Nope'],
            'path' => ['../../etc/passwd'],
            'path in namespace' => ['Foo\\..\\Bar'],
            'null' => [null],
            'empty string' => [''],
            'array' => [[Alert::class, 'make']],
        ];
    }

    #[DataProvider('invalidComponents')]
    public function test_invalid_component_is_refused($component)
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('must be the name of a class that extends Grafite\Html\Tags\HtmlComponent');

        new Tag($component);
    }

    public function test_exception_message_does_not_echo_the_value()
    {
        try {
            new Tag('Evil\\<script>');
            $this->fail('Expected the component to be refused.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringNotContainsString('Evil', $e->getMessage());
        }
    }
}
