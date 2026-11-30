<?php

namespace Tests\Unit\Components;

use Tests\ComponentTestCase;

class CookieConsentTest extends ComponentTestCase
{
    public function test_html_rendering()
    {
        $blade = (string) $this->blade('<x-html-cookie-consent />');

        $this->assertStringContainsString('id="html-cookie-consent"', $blade);
        $this->assertStringContainsString('We use cookies that are necessary', $blade);
    }

    public function test_html_rendering_with_slot()
    {
        $blade = (string) $this->blade('<x-html-cookie-consent>We bake <em>cookies</em>.</x-html-cookie-consent>');

        $this->assertStringContainsString('We bake <em>cookies</em>.', $blade);
        $this->assertStringNotContainsString('We use cookies that are necessary', $blade);
    }

    public function test_html_rendering_with_props()
    {
        $blade = (string) $this->blade(
            '<x-html-cookie-consent title="Cookies?" policy-url="/privacy" position="top" accept-text="Yes" reject-text="No" floating-button />'
        );

        $this->assertStringContainsString('Cookies?', $blade);
        $this->assertStringContainsString('<a href="/privacy">', $blade);
        $this->assertStringContainsString('html-cookie-consent-top', $blade);
        $this->assertStringContainsString('data-html-consent-accept>Yes</button>', $blade);
        $this->assertStringContainsString('data-html-consent-reject>No</button>', $blade);
        $this->assertStringContainsString('html-cookie-consent-floating', $blade);
    }

    public function test_blade_in_props_is_not_compiled()
    {
        $blade = (string) $this->blade('<x-html-cookie-consent :title="$title" />', ['title' => '{{ 7 * 191 }}']);

        $this->assertStringNotContainsString('1337', $blade);
    }
}
