<?php

namespace Tests\Unit;

use Grafite\Html\Tags\CookieConsent;
use Illuminate\Support\HtmlString;
use Tests\TestCase;

class CookieConsentTest extends TestCase
{
    public function test_banner_and_preferences_render_hidden_until_js_runs()
    {
        $html = CookieConsent::make()->render();

        $this->assertStringContainsString('id="html-cookie-consent"', $html);
        $this->assertStringContainsString('html-cookie-consent-bottom', $html);
        $this->assertMatchesRegularExpression('/<div id="html-cookie-consent"[^>]*hidden>/', $html);
        $this->assertStringContainsString('<dialog id="html-cookie-consent-preferences"', $html);
        $this->assertStringContainsString('role="region"', $html);
        $this->assertStringContainsString('aria-labelledby="html-cookie-consent-title"', $html);
    }

    public function test_accept_and_reject_have_equal_weight()
    {
        $html = CookieConsent::make()->render();

        $this->assertStringContainsString('<button type="button" class="btn btn-sm btn-primary" data-html-consent-reject>Reject all</button>', $html);
        $this->assertStringContainsString('<button type="button" class="btn btn-sm btn-primary" data-html-consent-accept>Accept all</button>', $html);
        $this->assertStringContainsString('data-html-consent-open>Customize</button>', $html);
        $this->assertStringContainsString('data-html-consent-save>Save preferences</button>', $html);
    }

    public function test_necessary_is_locked_and_optional_categories_are_not_pre_ticked()
    {
        $html = CookieConsent::make()->render();

        $this->assertMatchesRegularExpression('/data-html-consent-category="necessary"[^>]* checked disabled>/', $html);
        $this->assertStringContainsString('Always active', $html);

        foreach (['analytics', 'marketing', 'preferences'] as $category) {
            $this->assertMatchesRegularExpression('/data-html-consent-category="'.$category.'" aria-describedby="[^"]+">/', $html);
        }
    }

    public function test_bootstrap_4_switch_markup()
    {
        config(['html.bootstrap-version' => '4.6']);

        $html = CookieConsent::make()->render();

        $this->assertStringContainsString('custom-control custom-switch', $html);
        $this->assertStringContainsString('class="close"', $html);
    }

    public function test_bootstrap_5_switch_markup()
    {
        config(['html.bootstrap-version' => '5.3']);

        $html = CookieConsent::make()->render();

        $this->assertStringContainsString('form-check form-switch', $html);
        $this->assertStringContainsString('class="btn-close"', $html);
    }

    public function test_policy_link_from_setter_and_config()
    {
        $html = CookieConsent::make()->policyUrl('/privacy')->policyText('Privacy policy')->render();

        $this->assertStringContainsString('<a href="/privacy">Privacy policy</a>', $html);

        config(['html.cookie-consent.policy-url' => '/cookies']);

        $html = CookieConsent::make()->render();

        $this->assertStringContainsString('<a href="/cookies">Cookie policy</a>', $html);
    }

    public function test_no_policy_link_by_default()
    {
        $html = CookieConsent::make()->render();

        $this->assertStringNotContainsString('<a href=', $html);
    }

    public function test_floating_button()
    {
        $html = CookieConsent::make()->render();

        $this->assertStringNotContainsString('html-cookie-consent-floating', $html);

        $html = CookieConsent::make()->floatingButton()->floatingLabel('Privacy settings')->render();

        $this->assertStringContainsString('id="html-cookie-consent-floating"', $html);
        $this->assertStringContainsString('aria-label="Privacy settings"', $html);
    }

    public function test_position_falls_back_to_bottom()
    {
        $html = CookieConsent::make()->position('bottom-right')->render();
        $this->assertStringContainsString('html-cookie-consent-bottom-right', $html);

        $html = CookieConsent::make()->position('sideways')->render();
        $this->assertStringContainsString('html-cookie-consent-bottom"', $html);
    }

    public function test_text_is_escaped_but_html_strings_are_not()
    {
        $html = CookieConsent::make()
            ->title('<b>Title</b>')
            ->text('<script>alert(1)</script>')
            ->render();

        $this->assertStringContainsString('&lt;b&gt;Title&lt;/b&gt;', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);

        $html = CookieConsent::make()->text(new HtmlString('We use <strong>cookies</strong>.'))->render();

        $this->assertStringContainsString('We use <strong>cookies</strong>.', $html);
    }

    public function test_custom_categories()
    {
        $html = CookieConsent::make()->categories([
            'necessary' => ['title' => 'Essential'],
            'video' => ['title' => 'Video embeds', 'cookies' => ['YSC']],
        ])->render();

        $this->assertStringContainsString('Essential', $html);
        $this->assertStringContainsString('data-html-consent-category="video"', $html);
        $this->assertStringNotContainsString('data-html-consent-category="analytics"', $html);

        $js = CookieConsent::js();

        $this->assertStringContainsString('"video":{"locked":false,"cookies":["YSC"]}', $js);
    }

    public function test_js_carries_cookie_settings()
    {
        config([
            'html.cookie-consent.cookie' => 'site_consent',
            'html.cookie-consent.lifetime' => 180,
            'html.cookie-consent.reject-lifetime' => 7,
        ]);

        CookieConsent::make()->render();

        $js = CookieConsent::js();

        $this->assertStringContainsString('"cookie":"site_consent"', $js);
        $this->assertStringContainsString('"lifetime":180', $js);
        $this->assertStringContainsString('"rejectLifetime":7', $js);
        $this->assertStringContainsString('"necessary":{"locked":true', $js);
        $this->assertStringContainsString('"analytics":{"locked":false,"cookies":["_ga","_ga_*","_gid","_gat*"]}', $js);
        $this->assertStringContainsString('"googleConsentMode":{"enabled":false', $js);
        $this->assertStringContainsString('script[type="text/plain"][data-consent]', $js);
        $this->assertStringContainsString("new CustomEvent('html:consent'", $js);
        $this->assertEmpty(CookieConsent::scripts());
    }

    public function test_custom_id_is_used_in_markup_js_and_styles()
    {
        $html = CookieConsent::make()->id('consent')->render();

        $this->assertStringContainsString('id="consent"', $html);
        $this->assertStringContainsString('id="consent-preferences"', $html);
        $this->assertStringContainsString('"id":"consent"', CookieConsent::js());
        $this->assertStringContainsString('#consent-preferences', CookieConsent::styles());
    }
}
