<?php

namespace Tests\Unit;

use Grafite\Html\HtmlAssets;
use Grafite\Html\Tags\Lottie;
use InvalidArgumentException;
use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Tests\TestCase;

class LottieTest extends TestCase
{
    protected function scripts(): string
    {
        return app(HtmlAssets::class)->render('scripts');
    }

    public function test_styles_do_not_force_a_stroke_width()
    {
        Lottie::make()->icon('bell')->stroke(4)->color('red');
        Lottie::$id = 'icon';

        $css = Lottie::styles();

        $this->assertStringNotContainsString('stroke-width', $css);
        $this->assertStringContainsString('#icon svg g path[stroke-linecap]', $css);
        $this->assertStringContainsString('#icon svg g path:not([stroke-linecap])', $css);
        $this->assertStringContainsString('stroke: red;', $css);
        $this->assertStringContainsString('fill: red;', $css);
    }

    public function test_js_mounts_the_icon_with_the_given_stroke()
    {
        Lottie::make()->icon('bell')->stroke(4)->trigger('click');
        Lottie::$id = 'icon';

        $js = Lottie::js();

        $this->assertStringContainsString("window.GrafiteLottie.mount('icon', 'bell', 'click', 4);", $js);
        $this->assertStringNotContainsString('"nm":', $js);
    }

    public function test_js_defaults_stroke_to_three_pixels()
    {
        Lottie::make()->icon('bell');
        Lottie::$id = 'icon';

        $this->assertStringContainsString("window.GrafiteLottie.mount('icon', 'bell', '', 3);", Lottie::js());
    }

    public function test_runtime_scales_strokes_on_a_copy_of_the_icon_data()
    {
        Lottie::make()->icon('bell')->attributes(['id' => 'icon'])->render();

        $scripts = $this->scripts();

        $this->assertStringContainsString('window.GrafiteLottie.mount = function (id, name, trigger, strokePx)', $scripts);
        $this->assertStringContainsString('structuredClone(source)', $scripts);
        $this->assertStringContainsString('})(animationData, strokePx, svgContainer);', $scripts);
        $this->assertStringContainsString('animationData: animationData', $scripts);
    }

    public function test_html_rendering()
    {
        $html = Lottie::make()->icon('bell')->speed(2)->attributes(['id' => 'icon'])->render();

        $this->assertStringContainsString('id="icon"', $html);
        $this->assertStringContainsString('data-speed="2"', $html);
    }

    public function test_each_icon_and_the_runtime_are_emitted_once()
    {
        Lottie::make()->icon('bell')->attributes(['id' => 'one'])->render();
        Lottie::make()->icon('bell')->attributes(['id' => 'two'])->render();
        Lottie::make()->icon('calendar')->attributes(['id' => 'three'])->render();

        $scripts = $this->scripts();

        $this->assertSame(1, substr_count($scripts, ".icons['bell'] = {"));
        $this->assertSame(1, substr_count($scripts, ".icons['calendar'] = {"));
        $this->assertSame(1, substr_count($scripts, 'window.GrafiteLottie.mount = function'));
        $this->assertStringContainsString("mount('one', 'bell'", $scripts);
        $this->assertStringContainsString("mount('two', 'bell'", $scripts);
        $this->assertStringContainsString("mount('three', 'calendar'", $scripts);

        // The bell data alone is several KB: repeating it would show here.
        $bell = filesize(__DIR__.'/../../images/bell.json');
        $calendar = filesize(__DIR__.'/../../images/calendar.json');
        $this->assertLessThan($bell * 2 + $calendar, strlen($scripts));
    }

    public function test_icon_data_cannot_close_the_script()
    {
        Lottie::make()->icon('bell')->attributes(['id' => 'icon'])->render();

        $definition = app(HtmlAssets::class)->js['grafite-lottie-icon:bell'];

        $this->assertStringNotContainsString('<', $definition);
        $this->assertNotNull(json_decode(substr($definition, strpos($definition, '] = ') + 4, -1)));
    }

    public function test_icon_data_is_emitted_again_after_a_reset()
    {
        Lottie::make()->icon('bell')->attributes(['id' => 'icon'])->render();

        app(HtmlAssets::class)->reset();

        Lottie::make()->icon('bell')->attributes(['id' => 'icon'])->render();

        $this->assertSame(1, substr_count($this->scripts(), ".icons['bell'] = {"));
    }

    public function test_icons_are_found_regardless_of_the_working_directory()
    {
        $cwd = getcwd();
        chdir(sys_get_temp_dir());

        try {
            $html = Lottie::make()->icon('bell')->attributes(['id' => 'icon'])->render();
        } finally {
            chdir($cwd);
        }

        $this->assertStringContainsString('id="icon"', $html);
        $this->assertStringContainsString(".icons['bell'] = {", $this->scripts());
    }

    public function test_an_unknown_icon_throws()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Icon not found');

        Lottie::make()->icon('not-an-icon')->render();
    }

    public static function invalidIconNames(): array
    {
        return [
            'parent directory json' => ['../composer'],
            'deep traversal' => ['../../../../../../etc/passwd'],
            'backslash traversal' => ['..\\composer'],
            'absolute path' => ['/etc/passwd'],
            'nested path' => ['sub/bell'],
            'null byte' => ["bell\0"],
            'trailing newline' => ["bell\n"],
            'extension included' => ['bell.json'],
            'uppercase' => ['BELL'],
            'leading space' => [' bell'],
            'empty' => [''],
        ];
    }

    #[DataProvider('invalidIconNames')]
    public function test_an_icon_name_cannot_be_a_path_or_unknown_name($icon)
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Icon not found');

        Lottie::make()->icon($icon)->render();
    }

    public function test_icon_data_is_the_bundled_json()
    {
        Lottie::make()->icon('bell')->attributes(['id' => 'icon'])->render();

        $definition = app(HtmlAssets::class)->js['grafite-lottie-icon:bell'];
        $embedded = substr($definition, strpos($definition, '] = ') + 4, -1);

        $this->assertEquals(
            json_decode(file_get_contents(__DIR__.'/../../images/bell.json')),
            json_decode($embedded)
        );
    }

    public function test_icon_data_escapes_markup_and_rejects_non_json()
    {
        $definition = new ReflectionMethod(Lottie::class, 'iconDefinition');
        $file = tempnam(sys_get_temp_dir(), 'lottie');

        try {
            file_put_contents($file, '{"nm":"</script><script>alert(1)</script>","a":{},"b":"&"}');

            $js = $definition->invoke(null, 'test', $file);

            $this->assertStringNotContainsString('<', $js);
            $this->assertStringNotContainsString('>', $js);
            $this->assertStringNotContainsString('&', $js);
            $this->assertStringContainsString('"a":{}', $js);

            file_put_contents($file, 'alert(document.cookie)');

            $this->expectException(JsonException::class);

            $definition->invoke(null, 'test', $file);
        } finally {
            unlink($file);
        }
    }

    public function test_a_missing_icon_throws()
    {
        $this->expectException(InvalidArgumentException::class);

        Lottie::make()->render();
    }
}
