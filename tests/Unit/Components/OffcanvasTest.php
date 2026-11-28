<?php

namespace Tests\Unit\Components;

use Tests\ComponentTestCase;

class OffcanvasTest extends ComponentTestCase
{
    public function test_html_rendering()
    {
        $template = '<x-html-offcanvas id="Superman_Panel">Hello World</x-html-offcanvas>';

        $blade = (string) $this->blade($template);

        $this->assertStringContainsString('offcanvas-header', $blade);
        $this->assertStringContainsString('h5 id="offcanvasLabel_Superman_Panel"', $blade);
        $this->assertStringContainsString('data-bs-toggle="offcanvas"', $blade);
        $this->assertStringContainsString('Hello World', $blade);
        $this->assertStringNotContainsString('$slot', $blade);
    }

    public function test_slot_content_is_not_compiled_as_blade()
    {
        $template = '<x-html-offcanvas id="Panel">{{ $body }}</x-html-offcanvas>';

        $blade = (string) $this->blade($template, ['body' => '{{ 7 * 191 }}']);

        $this->assertStringContainsString('{{ 7 * 191 }}', html_entity_decode($blade));
        $this->assertStringNotContainsString('1337', $blade);
    }
}
