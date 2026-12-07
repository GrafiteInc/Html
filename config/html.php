<?php

/*
|--------------------------------------------------------------------------
| Html Config
|--------------------------------------------------------------------------
*/

return [

    'bootstrap-version' => '4.6',

    /*
    |--------------------------------------------------------------------------
    | Allowed URL Schemes
    |--------------------------------------------------------------------------
    |
    | URLs given to components (links, image sources, video sources) are only
    | rendered when they are relative or use one of these schemes. Anything
    | else, such as javascript: or vbscript:, is replaced with a safe fallback.
    |
    */

    'allowed-url-schemes' => ['http', 'https', 'mailto', 'tel'],

    /*
    |--------------------------------------------------------------------------
    | Minify Inline Assets
    |--------------------------------------------------------------------------
    |
    | When on, the inline CSS and JavaScript that components collect for
    | @htmlAssets, @htmlStyles and @htmlScripts is minified as it renders.
    | Off by default: minifying runs on the request path, and most of that
    | code is built per component instance. Each unique fragment is minified
    | once per process and kept in a small in-memory memo.
    |
    */

    'minify-assets' => env('HTML_MINIFY_ASSETS', false),

    /*
    |--------------------------------------------------------------------------
    | Cookie Consent
    |--------------------------------------------------------------------------
    |
    | Settings for <x-html-cookie-consent>, @consent and @consentDefaults.
    | Lifetimes are in days. Category titles and descriptions are passed
    | through __() when rendered, so they can be translated. Each category's
    | "cookies" are deleted when the visitor withdraws consent for it; end a
    | name with * to match a prefix.
    |
    */

    'cookie-consent' => [
        'cookie' => 'html_cookie_consent',
        'lifetime' => 365,
        'reject-lifetime' => 30,
        'reload-on-revoke' => true,
        'policy-url' => null,
        'floating-button' => false,

        'categories' => [
            'necessary' => [
                'title' => 'Necessary',
                'description' => 'Required for the site to work, such as security and keeping you signed in. These cannot be switched off.',
                'locked' => true,
            ],
            'analytics' => [
                'title' => 'Analytics',
                'description' => 'Help us understand how visitors use the site so we can improve it.',
                'cookies' => ['_ga', '_ga_*', '_gid', '_gat*'],
            ],
            'marketing' => [
                'title' => 'Marketing',
                'description' => 'Used to show relevant ads and to measure campaigns across other sites.',
                'cookies' => ['_fbp', '_gcl_*'],
            ],
            'preferences' => [
                'title' => 'Preferences',
                'description' => 'Remember choices you make, such as your language or region.',
            ],
        ],

        'google-consent-mode' => [
            'enabled' => false,
            'wait-for-update' => 500,
            'ads-data-redaction' => true,
            'url-passthrough' => false,
            'types' => [
                'ad_storage' => 'marketing',
                'ad_user_data' => 'marketing',
                'ad_personalization' => 'marketing',
                'analytics_storage' => 'analytics',
                'functionality_storage' => 'preferences',
                'personalization_storage' => 'preferences',
                'security_storage' => 'necessary',
            ],
        ],
    ],

];
