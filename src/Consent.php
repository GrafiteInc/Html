<?php

namespace Grafite\Html;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Reads the visitor's cookie consent on the server.
 *
 * The <x-html-cookie-consent> component writes the consent cookie in the
 * browser. This class reads that cookie so templates can skip rendering
 * markup the visitor has not agreed to, and so the Google Consent Mode
 * defaults can be printed before any Google tag loads.
 */
class Consent
{
    /**
     * The package's own cookie consent settings, used for any key the
     * app's published config/html.php leaves out.
     */
    public static function defaults(): array
    {
        static $defaults;

        return $defaults ??= (require __DIR__.'/../config/html.php')['cookie-consent'];
    }

    /**
     * The cookie consent settings, with defaults filled in.
     *
     * Categories are taken whole from the app config when it sets them, so
     * an app can remove a default category by leaving it out.
     */
    public static function config(): array
    {
        $defaults = static::defaults();
        $config = (array) config('html.cookie-consent', []);

        $merged = array_replace($defaults, $config);

        $merged['google-consent-mode'] = array_replace(
            $defaults['google-consent-mode'],
            (array) ($config['google-consent-mode'] ?? [])
        );

        $merged['categories'] = static::normalizeCategories((array) $merged['categories']);

        return $merged;
    }

    /**
     * Give every category a title, a description, a locked flag and a
     * cookie list. The necessary category is always locked on.
     */
    public static function normalizeCategories(array $categories): array
    {
        $normalized = [];

        foreach ($categories as $key => $category) {
            $category = (array) $category;

            $normalized[$key] = [
                'title' => $category['title'] ?? Str::headline((string) $key),
                'description' => $category['description'] ?? '',
                'locked' => $key === 'necessary' || ! empty($category['locked']),
                'cookies' => array_values((array) ($category['cookies'] ?? [])),
            ];
        }

        return $normalized;
    }

    /**
     * The stored consent record, or null when there is none or it cannot
     * be read.
     *
     * @return array{status: string, timestamp: ?string, categories: array<string, bool>}|null
     */
    public static function record(?Request $request = null): ?array
    {
        $request = $request ?? app('request');
        $raw = $request->cookie(static::config()['cookie']);

        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            $decoded = json_decode(rawurldecode($raw), true);
        }

        if (! is_array($decoded) || ! is_array($decoded['categories'] ?? null)) {
            return null;
        }

        $categories = [];

        foreach ($decoded['categories'] as $key => $value) {
            $categories[(string) $key] = $value === true;
        }

        return [
            'status' => is_string($decoded['status'] ?? null) ? $decoded['status'] : 'custom',
            'timestamp' => is_string($decoded['timestamp'] ?? null) ? $decoded['timestamp'] : null,
            'categories' => $categories,
        ];
    }

    /**
     * Whether the visitor has made a choice yet.
     */
    public static function given(?Request $request = null): bool
    {
        return static::record($request) !== null;
    }

    /**
     * Whether the visitor has allowed a category. Locked categories, such
     * as necessary, are always allowed.
     */
    public static function has(string $category, ?Request $request = null): bool
    {
        $categories = static::config()['categories'];

        if (! empty($categories[$category]['locked'])) {
            return true;
        }

        $record = static::record($request);

        return ($record['categories'][$category] ?? false) === true;
    }

    /**
     * The Google Consent Mode state for each consent type.
     *
     * @param  bool  $stored  use the visitor's stored choice rather than the denied defaults
     * @return array<string, string>
     */
    public static function googleConsentState(bool $stored = true, ?Request $request = null): array
    {
        $config = static::config();
        $categories = $config['categories'];
        $state = [];

        foreach ((array) $config['google-consent-mode']['types'] as $type => $category) {
            $granted = ! empty($categories[$category]['locked'])
                || ($stored && static::has($category, $request));

            $state[$type] = $granted ? 'granted' : 'denied';
        }

        return $state;
    }

    /**
     * The inline script that sets the Google Consent Mode defaults.
     *
     * It must run before any Google tag, so it is printed in the <head> by
     * the @consentDefaults directive rather than with the deferred
     * component scripts. It is empty when Consent Mode is turned off.
     */
    public static function defaultsScript(?string $nonce = null, ?Request $request = null): string
    {
        $mode = static::config()['google-consent-mode'];

        if (empty($mode['enabled'])) {
            return '';
        }

        $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

        $defaults = static::googleConsentState(false, $request);

        if (! empty($mode['wait-for-update'])) {
            $defaults['wait_for_update'] = (int) $mode['wait-for-update'];
        }

        $lines = [
            'window.dataLayer = window.dataLayer || [];',
            'window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };',
            "gtag('consent', 'default', ".json_encode($defaults, $flags).');',
        ];

        if (! empty($mode['ads-data-redaction'])) {
            $lines[] = "gtag('set', 'ads_data_redaction', true);";
        }

        if (! empty($mode['url-passthrough'])) {
            $lines[] = "gtag('set', 'url_passthrough', true);";
        }

        if (static::given($request)) {
            $lines[] = "gtag('consent', 'update', ".json_encode(static::googleConsentState(true, $request), $flags).');';
        }

        $nonceAttribute = $nonce ? ' nonce="'.e($nonce).'"' : '';

        return "<script{$nonceAttribute}>".implode("\n", $lines).'</script>';
    }
}
