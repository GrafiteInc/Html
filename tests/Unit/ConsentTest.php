<?php

namespace Tests\Unit;

use Grafite\Html\Consent;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ConsentTest extends TestCase
{
    protected function requestWithConsent(array $categories, string $status = 'custom', bool $encoded = false): Request
    {
        $value = json_encode([
            'status' => $status,
            'timestamp' => '2026-11-30T12:00:00.000Z',
            'categories' => $categories,
        ]);

        return Request::create('/', 'GET', [], [
            'html_cookie_consent' => $encoded ? rawurlencode($value) : $value,
        ]);
    }

    public function test_no_record_without_cookie()
    {
        $request = Request::create('/');

        $this->assertNull(Consent::record($request));
        $this->assertFalse(Consent::given($request));
        $this->assertFalse(Consent::has('analytics', $request));
    }

    public function test_necessary_is_always_allowed()
    {
        $this->assertTrue(Consent::has('necessary', Request::create('/')));
    }

    public function test_reads_record()
    {
        $request = $this->requestWithConsent(['necessary' => true, 'analytics' => true, 'marketing' => false]);

        $record = Consent::record($request);

        $this->assertSame('custom', $record['status']);
        $this->assertSame('2026-11-30T12:00:00.000Z', $record['timestamp']);
        $this->assertTrue(Consent::given($request));
        $this->assertTrue(Consent::has('analytics', $request));
        $this->assertFalse(Consent::has('marketing', $request));
        $this->assertFalse(Consent::has('preferences', $request));
    }

    public function test_reads_url_encoded_record()
    {
        $request = $this->requestWithConsent(['analytics' => true], 'accepted', true);

        $this->assertTrue(Consent::has('analytics', $request));
    }

    public function test_only_true_counts_as_consent()
    {
        $request = $this->requestWithConsent(['analytics' => 'yes', 'marketing' => 1]);

        $this->assertFalse(Consent::has('analytics', $request));
        $this->assertFalse(Consent::has('marketing', $request));
    }

    public function test_malformed_cookie_is_ignored()
    {
        foreach (['not json', '{"status":"accepted"}', '[]'] as $value) {
            $request = Request::create('/', 'GET', [], ['html_cookie_consent' => $value]);

            $this->assertNull(Consent::record($request), $value);
        }
    }

    public function test_cookie_name_comes_from_config()
    {
        config(['html.cookie-consent.cookie' => 'site_consent']);

        $request = Request::create('/', 'GET', [], [
            'site_consent' => json_encode(['categories' => ['analytics' => true]]),
        ]);

        $this->assertTrue(Consent::has('analytics', $request));
    }

    public function test_config_fills_in_defaults()
    {
        config(['html.cookie-consent' => ['lifetime' => 90]]);

        $config = Consent::config();

        $this->assertSame(90, $config['lifetime']);
        $this->assertSame('html_cookie_consent', $config['cookie']);
        $this->assertSame(500, $config['google-consent-mode']['wait-for-update']);
        $this->assertTrue($config['categories']['necessary']['locked']);
    }

    public function test_app_categories_replace_the_defaults()
    {
        config(['html.cookie-consent.categories' => [
            'necessary' => ['locked' => false],
            'video' => [],
        ]]);

        $categories = Consent::config()['categories'];

        $this->assertSame(['necessary', 'video'], array_keys($categories));
        $this->assertTrue($categories['necessary']['locked']);
        $this->assertSame('Video', $categories['video']['title']);
        $this->assertSame([], $categories['video']['cookies']);
    }

    public function test_consent_cookie_is_not_encrypted()
    {
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

        $middleware = $this->app->make(EncryptCookies::class);

        $this->assertTrue($middleware->isDisabled('html_cookie_consent'));
    }

    public function test_consent_blade_directive()
    {
        $template = "@consent('analytics')yes @elseconsent('marketing')maybe @else no @endconsent";

        $this->app->instance('request', $this->requestWithConsent(['analytics' => true]));
        $this->assertStringContainsString('yes', Blade::render($template));

        $this->app->instance('request', $this->requestWithConsent(['marketing' => true]));
        $this->assertStringContainsString('maybe', Blade::render($template));

        $this->app->instance('request', Request::create('/'));
        $this->assertStringContainsString('no', Blade::render($template));
    }

    public function test_defaults_script_is_empty_when_consent_mode_is_off()
    {
        $this->assertSame('', Consent::defaultsScript());
        $this->assertSame('', Blade::render('@consentDefaults'));
    }

    public function test_defaults_script_denies_until_consent()
    {
        config(['html.cookie-consent.google-consent-mode.enabled' => true]);

        $script = Consent::defaultsScript('abc123', Request::create('/'));

        $this->assertStringStartsWith('<script nonce="abc123">', $script);
        $this->assertStringContainsString("gtag('consent', 'default', {", $script);
        $this->assertStringContainsString('"analytics_storage":"denied"', $script);
        $this->assertStringContainsString('"ad_user_data":"denied"', $script);
        $this->assertStringContainsString('"security_storage":"granted"', $script);
        $this->assertStringContainsString('"wait_for_update":500', $script);
        $this->assertStringContainsString("gtag('set', 'ads_data_redaction', true);", $script);
        $this->assertStringNotContainsString('url_passthrough', $script);
        $this->assertStringNotContainsString("'update'", $script);
    }

    public function test_defaults_script_updates_from_stored_consent()
    {
        config(['html.cookie-consent.google-consent-mode.enabled' => true]);

        $script = Consent::defaultsScript(null, $this->requestWithConsent(['analytics' => true]));

        $this->assertStringStartsWith('<script>', $script);
        $this->assertStringContainsString("gtag('consent', 'update', {", $script);
        $this->assertMatchesRegularExpression("/'update', \{[^}]*\"analytics_storage\":\"granted\"/", $script);
        $this->assertMatchesRegularExpression("/'update', \{[^}]*\"ad_storage\":\"denied\"/", $script);
    }

    public function test_consent_defaults_directive_passes_nonce()
    {
        config(['html.cookie-consent.google-consent-mode.enabled' => true]);

        $html = Blade::render('@consentDefaults($nonce)', ['nonce' => 'n0nce']);

        $this->assertStringContainsString('<script nonce="n0nce">', $html);
    }
}
