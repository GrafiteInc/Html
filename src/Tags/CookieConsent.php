<?php

namespace Grafite\Html\Tags;

use Grafite\Html\Consent;
use Illuminate\Contracts\Support\Htmlable;

/**
 * A cookie consent banner with a preferences dialog.
 *
 * Scripts and embeds marked with data-consent stay inert until the visitor
 * allows their category. The visitor's choice is stored in a cookie that
 * Grafite\Html\Consent can read on the server.
 */
class CookieConsent extends HtmlComponent
{
    public const POSITIONS = ['bottom', 'top', 'bottom-left', 'bottom-right'];

    public static $title;

    public static $policyUrl;

    public static $policyText;

    public static $position;

    public static $floatingButton;

    public static $floatingLabel;

    public static $acceptText;

    public static $rejectText;

    public static $customizeText;

    public static $saveText;

    public static $preferencesTitle;

    public static $preferencesText;

    public static $categories;

    public static function title($value)
    {
        self::$title = $value;

        return new static;
    }

    public static function policyUrl($value)
    {
        self::$policyUrl = $value;

        return new static;
    }

    public static function policyText($value)
    {
        self::$policyText = $value;

        return new static;
    }

    public static function position($value)
    {
        self::$position = $value;

        return new static;
    }

    public static function floatingButton($state = true)
    {
        self::$floatingButton = (bool) $state;

        return new static;
    }

    public static function floatingLabel($value)
    {
        self::$floatingLabel = $value;

        return new static;
    }

    public static function acceptText($value)
    {
        self::$acceptText = $value;

        return new static;
    }

    public static function rejectText($value)
    {
        self::$rejectText = $value;

        return new static;
    }

    public static function customizeText($value)
    {
        self::$customizeText = $value;

        return new static;
    }

    public static function saveText($value)
    {
        self::$saveText = $value;

        return new static;
    }

    public static function preferencesTitle($value)
    {
        self::$preferencesTitle = $value;

        return new static;
    }

    public static function preferencesText($value)
    {
        self::$preferencesText = $value;

        return new static;
    }

    public static function categories(array $categories)
    {
        self::$categories = $categories;

        return new static;
    }

    protected static function elementId(): string
    {
        return (string) (self::$id ?? 'html-cookie-consent');
    }

    protected static function resolvedCategories(): array
    {
        if (is_array(self::$categories)) {
            return Consent::normalizeCategories(self::$categories);
        }

        return Consent::config()['categories'];
    }

    protected static function resolvedPosition(): string
    {
        return in_array(self::$position, self::POSITIONS, true) ? self::$position : 'bottom';
    }

    public static function js()
    {
        $config = Consent::config();
        $mode = $config['google-consent-mode'];

        $categories = [];

        foreach (self::resolvedCategories() as $key => $category) {
            $categories[$key] = [
                'locked' => $category['locked'],
                'cookies' => $category['cookies'],
            ];
        }

        $options = json_encode([
            'id' => self::elementId(),
            'cookie' => $config['cookie'],
            'lifetime' => (float) $config['lifetime'],
            'rejectLifetime' => (float) $config['reject-lifetime'],
            'reloadOnRevoke' => (bool) $config['reload-on-revoke'],
            'categories' => (object) $categories,
            'googleConsentMode' => [
                'enabled' => (bool) $mode['enabled'],
                'types' => (object) $mode['types'],
            ],
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return '(function (config) {'.self::script()."})({$options});";
    }

    protected static function script(): string
    {
        return <<<'JS'
            var existing = window.HtmlCookieConsent;

            if (existing && existing.booted) {
                existing.boot();
                return;
            }

            var lastOpener = null;

            function byId(suffix) {
                return document.getElementById(config.id + (suffix || ''));
            }

            function read() {
                var pairs = document.cookie ? document.cookie.split('; ') : [];

                for (var i = 0; i < pairs.length; i++) {
                    var index = pairs[i].indexOf('=');

                    if (pairs[i].slice(0, index) !== config.cookie) {
                        continue;
                    }

                    try {
                        var state = JSON.parse(decodeURIComponent(pairs[i].slice(index + 1)));

                        if (state && typeof state.categories === 'object' && state.categories !== null) {
                            return state;
                        }
                    } catch (error) {}

                    return null;
                }

                return null;
            }

            function write(state) {
                var days = state.status === 'rejected' ? config.rejectLifetime : config.lifetime;

                document.cookie = config.cookie + '=' + encodeURIComponent(JSON.stringify(state))
                    + '; max-age=' + Math.round(days * 86400)
                    + '; path=/; SameSite=Lax'
                    + (location.protocol === 'https:' ? '; Secure' : '');
            }

            function has(category, state) {
                var definition = config.categories[category];

                if (definition && definition.locked) {
                    return true;
                }

                if (state === undefined) {
                    state = read();
                }

                return !! (state && state.categories[category] === true);
            }

            function optional() {
                return Object.keys(config.categories).filter(function (key) {
                    return ! config.categories[key].locked;
                });
            }

            function build(status, choices) {
                var categories = {};

                Object.keys(config.categories).forEach(function (key) {
                    categories[key] = config.categories[key].locked ? true : !! choices[key];
                });

                return { status: status, timestamp: new Date().toISOString(), categories: categories };
            }

            function allowed(node, state) {
                return node.getAttribute('data-consent').split(/\s+/).filter(Boolean).every(function (category) {
                    return has(category, state);
                });
            }

            function activate(node) {
                if (node.hasAttribute('data-consent-activated')) {
                    return;
                }

                node.setAttribute('data-consent-activated', '');

                if (node.tagName === 'SCRIPT') {
                    var script = document.createElement('script');

                    Array.prototype.forEach.call(node.attributes, function (attribute) {
                        if (['type', 'data-type', 'nonce'].indexOf(attribute.name) === -1) {
                            script.setAttribute(attribute.name, attribute.value);
                        }
                    });

                    script.type = node.getAttribute('data-type') || 'text/javascript';
                    script.async = node.hasAttribute('async');

                    if (node.nonce) {
                        script.nonce = node.nonce;
                    }

                    if (! node.src) {
                        script.text = node.text;
                    }

                    node.parentNode.replaceChild(script, node);

                    return;
                }

                node.setAttribute('src', node.getAttribute('data-src'));
            }

            function scan(state) {
                document.querySelectorAll('script[type="text/plain"][data-consent], [data-consent][data-src]').forEach(function (node) {
                    if (allowed(node, state)) {
                        activate(node);
                    }
                });
            }

            function googleUpdate(state) {
                if (! config.googleConsentMode.enabled) {
                    return;
                }

                window.dataLayer = window.dataLayer || [];

                var gtag = window.gtag || function () { window.dataLayer.push(arguments); };
                var update = {};

                Object.keys(config.googleConsentMode.types).forEach(function (type) {
                    update[type] = has(config.googleConsentMode.types[type], state) ? 'granted' : 'denied';
                });

                gtag('consent', 'update', update);
                window.dataLayer.push({ event: 'cookie_consent_update', cookie_consent: state.categories });
            }

            function apply(state, initial) {
                scan(state);

                if (state) {
                    googleUpdate(state);
                }

                document.dispatchEvent(new CustomEvent('html:consent', {
                    detail: { state: state, initial: !! initial }
                }));
            }

            function expire(name) {
                var base = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
                var parts = location.hostname.split('.');

                document.cookie = base;

                for (var i = 0; i < parts.length - 1; i++) {
                    document.cookie = base + '; domain=.' + parts.slice(i).join('.');
                }
            }

            function purge(category) {
                var patterns = config.categories[category].cookies || [];

                if (! patterns.length || ! document.cookie) {
                    return;
                }

                document.cookie.split('; ').forEach(function (pair) {
                    var name = pair.split('=')[0];

                    var matched = patterns.some(function (pattern) {
                        return pattern.slice(-1) === '*'
                            ? name.indexOf(pattern.slice(0, -1)) === 0
                            : name === pattern;
                    });

                    if (name && name !== config.cookie && matched) {
                        expire(name);
                    }
                });
            }

            function show(visible) {
                var banner = byId();
                var floating = byId('-floating');

                if (banner) {
                    banner.hidden = ! visible;
                }

                if (floating) {
                    floating.hidden = visible;
                }
            }

            function open(opener) {
                var dialog = byId('-preferences');

                if (! dialog) {
                    return;
                }

                lastOpener = opener || document.activeElement;

                var state = read();

                dialog.querySelectorAll('[data-html-consent-category]').forEach(function (input) {
                    input.checked = has(input.getAttribute('data-html-consent-category'), state);
                });

                if (typeof dialog.showModal === 'function') {
                    if (! dialog.open) {
                        dialog.showModal();
                    }
                } else {
                    dialog.setAttribute('open', '');
                }
            }

            function close() {
                var dialog = byId('-preferences');

                if (! dialog) {
                    return;
                }

                if (typeof dialog.close === 'function') {
                    if (dialog.open) {
                        dialog.close();
                    }
                } else {
                    dialog.removeAttribute('open');
                }
            }

            function restoreFocus() {
                var target = lastOpener;
                var floating = byId('-floating');

                if (! target || ! document.contains(target) || target.offsetParent === null) {
                    target = floating && ! floating.hidden ? floating : null;
                }

                if (target) {
                    target.focus();
                }

                lastOpener = null;
            }

            function save(status, choices) {
                var previous = read();
                var state = build(status, choices);

                write(state);

                var withheld = optional().filter(function (key) {
                    return ! state.categories[key];
                });

                var revoked = previous ? withheld.filter(function (key) {
                    return previous.categories[key] === true;
                }) : [];

                withheld.forEach(purge);

                show(false);
                close();

                if (revoked.length && config.reloadOnRevoke) {
                    location.reload();

                    return state;
                }

                apply(state, false);

                return state;
            }

            function all(value) {
                var choices = {};

                optional().forEach(function (key) {
                    choices[key] = value;
                });

                return choices;
            }

            function saveFromDialog() {
                var dialog = byId('-preferences');
                var choices = {};

                if (dialog) {
                    dialog.querySelectorAll('[data-html-consent-category]').forEach(function (input) {
                        choices[input.getAttribute('data-html-consent-category')] = input.checked;
                    });
                }

                var granted = optional().filter(function (key) {
                    return choices[key];
                });

                var status = granted.length === 0
                    ? 'rejected'
                    : (granted.length === optional().length ? 'accepted' : 'custom');

                return save(status, choices);
            }

            function bindDialog() {
                var dialog = byId('-preferences');

                if (dialog && ! dialog.hasAttribute('data-html-consent-bound')) {
                    dialog.setAttribute('data-html-consent-bound', '');
                    dialog.addEventListener('close', restoreFocus);
                }
            }

            function boot() {
                var state = read();

                bindDialog();
                show(! state);
                apply(state, true);
            }

            document.addEventListener('click', function (event) {
                var target = event.target.closest
                    ? event.target.closest('[data-html-consent-open], [data-html-consent-accept], [data-html-consent-reject], [data-html-consent-save], [data-html-consent-close]')
                    : null;

                if (! target) {
                    return;
                }

                event.preventDefault();

                if (target.hasAttribute('data-html-consent-open')) {
                    open(target);
                } else if (target.hasAttribute('data-html-consent-accept')) {
                    save('accepted', all(true));
                } else if (target.hasAttribute('data-html-consent-reject')) {
                    save('rejected', all(false));
                } else if (target.hasAttribute('data-html-consent-save')) {
                    saveFromDialog();
                } else {
                    close();
                }
            });

            window.HtmlCookieConsent = {
                booted: true,
                boot: boot,
                get: read,
                has: function (category) { return has(category); },
                open: function () { open(document.activeElement); },
                close: close,
                accept: function () { return save('accepted', all(true)); },
                reject: function () { return save('rejected', all(false)); },
                scan: function () { scan(read()); },
                reset: function () {
                    expire(config.cookie);
                    show(true);
                }
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', boot);
            } else {
                boot();
            }
        JS;
    }

    public static function styles()
    {
        $id = self::elementId();

        return <<<CSS
            #{$id} {
                position: fixed;
                left: 1rem;
                right: 1rem;
                z-index: 30010;
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 1rem;
                padding: 1rem 1.25rem;
                background: var(--bs-body-bg, #fff);
                color: var(--bs-body-color, #212529);
                border: 1px solid var(--bs-border-color, rgba(0, 0, 0, .125));
                border-radius: .5rem;
                box-shadow: 0 .5rem 1.5rem rgba(0, 0, 0, .15);
            }
            #{$id}[hidden] { display: none; }
            #{$id}.html-cookie-consent-bottom { bottom: 1rem; }
            #{$id}.html-cookie-consent-top { top: 1rem; }
            #{$id}.html-cookie-consent-bottom-left,
            #{$id}.html-cookie-consent-bottom-right { bottom: 1rem; max-width: 26rem; }
            #{$id}.html-cookie-consent-bottom-left { right: auto; }
            #{$id}.html-cookie-consent-bottom-right { left: auto; }
            #{$id} .html-cookie-consent-body { flex: 1 1 20rem; }
            #{$id} .html-cookie-consent-title { margin: 0 0 .25rem; font-size: 1rem; font-weight: 600; }
            #{$id} .html-cookie-consent-text { margin: 0; font-size: .875rem; }
            #{$id} .html-cookie-consent-actions { display: flex; flex-wrap: wrap; gap: .5rem; }
            #{$id}-preferences {
                width: min(36rem, calc(100% - 2rem));
                max-height: calc(100% - 2rem);
                padding: 1.5rem;
                background: var(--bs-body-bg, #fff);
                color: var(--bs-body-color, #212529);
                border: 0;
                border-radius: .5rem;
                box-shadow: 0 .5rem 2rem rgba(0, 0, 0, .25);
            }
            #{$id}-preferences::backdrop { background: rgba(0, 0, 0, .5); }
            #{$id}-preferences .html-cookie-consent-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; }
            #{$id}-preferences .html-cookie-consent-category { padding: .75rem 0; border-top: 1px solid var(--bs-border-color, rgba(0, 0, 0, .125)); }
            #{$id}-preferences .html-cookie-consent-category p { margin: .25rem 0 0; font-size: .875rem; opacity: .8; }
            #{$id}-preferences .html-cookie-consent-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: .5rem; margin-top: 1rem; }
            #{$id}-floating {
                position: fixed;
                bottom: 1rem;
                left: 1rem;
                z-index: 30000;
                width: 2.75rem;
                height: 2.75rem;
                padding: 0;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                border-radius: 50%;
                box-shadow: 0 .25rem .75rem rgba(0, 0, 0, .2);
            }
            #{$id}-floating[hidden] { display: none; }
            #{$id}.html-cookie-consent-bottom-left ~ #{$id}-floating { left: auto; right: 1rem; }
            @media (max-width: 576px) {
                #{$id}, #{$id}.html-cookie-consent-bottom-left, #{$id}.html-cookie-consent-bottom-right { left: .5rem; right: .5rem; max-width: none; }
                #{$id} .html-cookie-consent-actions .btn { flex: 1 1 auto; }
            }
            @media (prefers-reduced-motion: no-preference) {
                #{$id} { animation: html-cookie-consent-in .2s ease-out; }
                @keyframes html-cookie-consent-in { from { opacity: 0; transform: translateY(.5rem); } to { opacity: 1; transform: none; } }
            }
        CSS;
    }

    protected static function message(): string
    {
        $text = self::$text;

        if ($text instanceof Htmlable) {
            $text = $text->toHtml();

            if (trim($text) !== '') {
                return $text;
            }
        } elseif (is_string($text) && trim($text) !== '') {
            return e($text);
        }

        return e(__('We use cookies that are necessary for this site to work. With your consent, we also use optional cookies for analytics, marketing and remembering your preferences. You can change your choice at any time.'));
    }

    protected static function categoryInput(string $id, string $key, array $category, bool $bootstrap5): string
    {
        $inputId = e("{$id}-category-{$key}");
        $descriptionId = e("{$id}-category-{$key}-description");
        $name = e($key);
        $title = e(__($category['title']));
        $description = $category['description'] !== '' ? e(__($category['description'])) : '';
        $state = $category['locked'] ? ' checked disabled' : '';
        $always = $category['locked'] ? ' <small class="text-muted">('.e(__('Always active')).')</small>' : '';
        $describedBy = $description !== '' ? " aria-describedby=\"{$descriptionId}\"" : '';
        $help = $description !== '' ? "<p id=\"{$descriptionId}\">{$description}</p>" : '';

        if ($bootstrap5) {
            return <<<HTML
                <div class="html-cookie-consent-category">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="{$inputId}" name="{$name}" data-html-consent-category="{$name}"{$describedBy}{$state}>
                        <label class="form-check-label" for="{$inputId}">{$title}{$always}</label>
                    </div>
                    {$help}
                </div>
            HTML;
        }

        return <<<HTML
            <div class="html-cookie-consent-category">
                <div class="custom-control custom-switch">
                    <input class="custom-control-input" type="checkbox" role="switch" id="{$inputId}" name="{$name}" data-html-consent-category="{$name}"{$describedBy}{$state}>
                    <label class="custom-control-label" for="{$inputId}">{$title}{$always}</label>
                </div>
                {$help}
            </div>
        HTML;
    }

    public static function process()
    {
        $config = Consent::config();
        $bootstrap5 = self::usingBootstrap5();

        $rawId = self::elementId();
        $id = e($rawId);
        $position = self::resolvedPosition();
        $css = self::$css ? ' '.e(self::$css) : '';

        $title = e(self::$title ?? __('We use cookies'));
        $message = self::message();
        $accept = e(self::$acceptText ?? __('Accept all'));
        $reject = e(self::$rejectText ?? __('Reject all'));
        $customize = e(self::$customizeText ?? __('Customize'));
        $save = e(self::$saveText ?? __('Save preferences'));
        $preferencesTitle = e(self::$preferencesTitle ?? __('Cookie preferences'));
        $preferencesText = e(self::$preferencesText ?? __('Choose which optional cookies you allow. Necessary cookies are always on because the site cannot work without them.'));
        $closeLabel = e(__('Close'));

        $policy = '';
        $policyUrl = self::$policyUrl ?? $config['policy-url'];

        if ($policyUrl) {
            $policyText = e(self::$policyText ?? __('Cookie policy'));
            $policy = ' <a href="'.e($policyUrl).'">'.$policyText.'</a>';
        }

        $categories = '';

        foreach (self::resolvedCategories() as $key => $category) {
            $categories .= self::categoryInput($rawId, (string) $key, $category, $bootstrap5);
        }

        $closeButton = $bootstrap5
            ? "<button type=\"button\" class=\"btn-close\" aria-label=\"{$closeLabel}\" data-html-consent-close></button>"
            : "<button type=\"button\" class=\"close\" aria-label=\"{$closeLabel}\" data-html-consent-close><span aria-hidden=\"true\">&times;</span></button>";

        $floating = '';
        $showFloating = self::$floatingButton ?? (bool) $config['floating-button'];

        if ($showFloating) {
            $floatingLabel = e(self::$floatingLabel ?? __('Cookie settings'));
            $floating = <<<HTML
                <button type="button" id="{$id}-floating" class="btn btn-light html-cookie-consent-floating" aria-label="{$floatingLabel}" title="{$floatingLabel}" data-html-consent-open hidden>
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"/><path d="M8.5 8.5v.01"/><path d="M16 15.5v.01"/><path d="M12 12v.01"/><path d="M11 17v.01"/><path d="M7 14v.01"/></svg>
                </button>
            HTML;
        }

        self::$html = <<<HTML
            <div id="{$id}" class="html-cookie-consent html-cookie-consent-{$position}{$css}" role="region" aria-labelledby="{$id}-title" aria-describedby="{$id}-text" hidden>
                <div class="html-cookie-consent-body">
                    <h2 class="html-cookie-consent-title" id="{$id}-title">{$title}</h2>
                    <div class="html-cookie-consent-text" id="{$id}-text">{$message}{$policy}</div>
                </div>
                <div class="html-cookie-consent-actions">
                    <button type="button" class="btn btn-sm btn-primary" data-html-consent-reject>{$reject}</button>
                    <button type="button" class="btn btn-sm btn-primary" data-html-consent-accept>{$accept}</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-html-consent-open>{$customize}</button>
                </div>
            </div>
            <dialog id="{$id}-preferences" class="html-cookie-consent-preferences" aria-labelledby="{$id}-preferences-title" aria-describedby="{$id}-preferences-text">
                <div class="html-cookie-consent-header">
                    <h2 class="h5" id="{$id}-preferences-title">{$preferencesTitle}</h2>
                    {$closeButton}
                </div>
                <p id="{$id}-preferences-text">{$preferencesText}</p>
                {$categories}
                <div class="html-cookie-consent-actions">
                    <button type="button" class="btn btn-primary" data-html-consent-reject>{$reject}</button>
                    <button type="button" class="btn btn-primary" data-html-consent-accept>{$accept}</button>
                    <button type="button" class="btn btn-outline-primary" data-html-consent-save>{$save}</button>
                </div>
            </dialog>
            {$floating}
        HTML;
    }
}
