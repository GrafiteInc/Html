<?php

namespace Tests\Unit;

use Grafite\Html\Tags\Code;
use Tests\TestCase;

class CodeTest extends TestCase
{
    public function test_html_rendering()
    {
        $html = Code::make()->body('<?php echo "hello";')->language('php')->render();

        $this->assertStringContainsString('<pre class="border rounded p-3 bg-body-tertiary">', $html);
        $this->assertStringContainsString('hello', $html);
    }

    public function test_highlights_with_inline_styles()
    {
        $html = Code::make()->body('<?php $value = 1;')->language('php')->render();

        $this->assertStringContainsString('style="', $html);
    }
}
