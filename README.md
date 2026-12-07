![Grafite HTML](GrafiteHtml-banner.png)

**HTML** - A handy set of HTML generators for Laravel.

[![Build Status](https://github.com/GrafiteInc/Html/actions/workflows/php-package-tests.yml/badge.svg?branch=main)](https://github.com/GrafiteInc/Html/actions/workflows/php-package-tests.yml)
[![Maintainability](https://qlty.sh/badges/319c1648-63aa-47e0-b9b7-1b03c8b93f6d/maintainability.svg)](https://qlty.sh/gh/GrafiteInc/projects/Html)
[![Packagist](https://img.shields.io/packagist/dt/grafite/html.svg)](https://packagist.org/packages/grafite/html)
[![license](https://img.shields.io/github/license/mashape/apistatus.svg)](https://packagist.org/packages/grafite/html)

The HTML package lets you generate forms as well as fields with standard make commands. Inside your forms for models you can specify the fields that need to be generated and then simply pass the form to the view. No more writing html forms, error handling etc. It can handle Eloquent relationships and easily work with ajax requests for more dynamic form submissions.

##### Author(s):
* [Matt Lantz](https://github.com/mlantz) ([@mattylantz](http://twitter.com/mattylantz), mattlantz at gmail dot com)

## Requirements

1. PHP 7.3+|8.1+
2. OpenSSL

## Compatibility and Support

| Laravel Version | Package Tag | Supported |
|-----------------|-------------|-----------|
| ^12.x - ^13.x | 2.x | yes |
| ^7.x - ^12.x | 1.x | yes |

### Installation

Start a new Laravel project:
```php
composer create-project laravel/laravel your-project-name
```

Then run the following to add HTML
```php
composer require "grafite/html"
```

Time to publish those assets!
```php
php artisan vendor:publish --provider="Grafite\Html\HtmlProvider"
```

## Minifying Inline Assets

Components collect inline CSS and JavaScript, which `@htmlAssets`, `@htmlStyles` and `@htmlScripts` output. This code is not minified by default. Minifying runs on every request, and most of the code is built for each component instance, so the work can't be shared between requests. Gzip or Brotli compression removes most of the size difference.

To minify it anyway, set `minify-assets` to `true` in `config/html.php`, or set `HTML_MINIFY_ASSETS=true`. Each unique fragment is then minified once per PHP process and kept in a small in-memory memo. This helps most under Octane and queue workers. `Grafite\Html\HtmlAssets::flushMinified()` clears the memo.

## Cookie Consent

`<x-html-cookie-consent>` shows a consent banner with Accept all, Reject all and per-category preferences. Settings live under `cookie-consent` in `config/html.php`.

```blade
<head>
    {{-- Only needed with google-consent-mode enabled. Place it before the Google tag. --}}
    @consentDefaults($nonce)
</head>
<body>
    {{-- Held back until the visitor allows analytics --}}
    <script type="text/plain" data-consent="analytics" src="https://example.com/analytics.js"></script>
    <iframe data-consent="marketing" data-src="https://www.youtube-nocookie.com/embed/..."></iframe>

    {{-- Rendered on the server only when allowed. Don't cache this markup across visitors. --}}
    @consent('marketing')
        ...
    @endconsent

    <x-html-cookie-consent policy-url="/privacy" floating-button />
    @htmlAssets($nonce)
</body>
```

Any element with `data-html-consent-open` reopens the preferences, so visitors can withdraw consent. In PHP, use `Grafite\Html\Consent::has('analytics')`. In JavaScript, use `window.HtmlCookieConsent.has('analytics')` or listen for the `html:consent` event.

## Escaping and Trusted Markup

Components escape the values you give them for the place they end up in. Escaped values include text, titles, headings, labels, table cells and headers, breadcrumb and list titles, ids, classes and attribute values. A value such as `<img src=x onerror=alert(1)>` from a database renders as text, not as markup.

- **URLs** (links, image, video and poster sources) must be relative or use an allowed scheme. The default schemes are `http`, `https`, `mailto` and `tel`. Anything else, such as `javascript:`, is replaced with `#` for links and an empty value for sources. Raster `data:image/...` URLs are accepted for images. Change the list with `allowed-url-schemes` in `config/html.php`.
- **CSS values** (colours, sizes, durations) keep only the characters CSS values need, so they cannot add declarations.
- **Values placed in JavaScript** (ids, options, popover content) are encoded as JavaScript strings or numbers.
- **Attribute names** passed to `attributes()` must be valid names. Invalid names are dropped.

To put markup into a value on purpose, pass an `Illuminate\Support\HtmlString`, or any other `Htmlable`:

```php
use Illuminate\Support\HtmlString;

Table::make()->collection(collect([
    (object) ['name' => $user->name, 'actions' => new HtmlString('<a href="/users/1/edit">Edit</a>')],
]));

Alert::make()->text(new HtmlString('<strong>Saved.</strong>'));
```

Blade slots are already trusted markup, so `<x-html-dropdown-item url="/a"><i class="fa fa-star"></i> {{ $name }}</x-html-dropdown-item>` works as before. Blade still escapes `{{ $name }}`.

A few inputs are trusted markup or code by design. Only pass them content you control:

- markup: `body`, `content`, `header` and `footer` (Card, Modal, Offcanvas, Hero, Tilt and similar), `items` that hold rendered child components (Nav, NavBar, NavDropdown, dropdown buttons, Feed), the string bodies of Accordion items, FeedItem and Dock `icon`, and Swap `on`/`off`
- JavaScript: `onClick` on buttons, and Map `click` handlers

`<x-html-tag component="...">` renders only classes that extend `Grafite\Html\Tags\HtmlComponent`, which includes classes made with `make:global-component`. Any other value throws an `InvalidArgumentException`. Never take the class name directly from request data. To choose a component from input, map known keys to classes in your own code.

### Upgrading to 2.0

Escaping is the only breaking change. If you passed HTML into a value such as a table cell, heading, title, label or `text()`, wrap it in `new HtmlString(...)` or move it into a slot. Plain text values render the same as before.

## Documentation

[https://docs.grafite.ca/utilities/html](https://docs.grafite.ca/utilities/html)

## License
HTML is open-sourced software licensed under the [MIT license](http://opensource.org/licenses/MIT)

### Bug Reporting and Feature Requests
Please add as many details as possible regarding submission of issues and feature requests

### Disclaimer
THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.
