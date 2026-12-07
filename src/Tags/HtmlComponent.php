<?php

namespace Grafite\Html\Tags;

use BackedEnum;
use Grafite\Html\HtmlAssets;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use ReflectionClass;
use ReflectionProperty;

class HtmlComponent
{
    public static $id;

    public static $css;

    public static $url;

    public static $text;

    public static $html;

    public static $onClick;

    public static $menuCss;

    public static $items = [];

    public static $attributes = [];

    public static $data = [];

    /**
     * Cache of resettable property names keyed by class. Class definitions
     * never change at runtime, so the reflection scan only runs once per
     * component class instead of on every make() call.
     *
     * @var array<string, array<int, string>>
     */
    protected static $propertyCache = [];

    public static function make()
    {
        $class = static::class;

        if (! isset(static::$propertyCache[$class])) {
            $names = [];

            $properties = (new ReflectionClass($class))
                ->getProperties(ReflectionProperty::IS_PUBLIC | ReflectionProperty::IS_PROTECTED);

            foreach ($properties as $property) {
                $name = $property->getName();

                // Never reset our own cache, it would defeat the purpose.
                if ($name !== 'propertyCache') {
                    $names[] = $name;
                }
            }

            static::$propertyCache[$class] = $names;
        }

        foreach (static::$propertyCache[$class] as $propertyName) {
            static::$$propertyName = null;
        }

        self::$items = [];
        self::$attributes = [];

        return new static;
    }

    public static function onClick($onClick)
    {
        self::$onClick = $onClick;

        return new static;
    }

    public static function items($items)
    {
        self::$items = $items;

        return new static;
    }

    /**
     * Join the items into one string of HTML.
     *
     * Each item is cast to a string first. Collection::implode() plucks
     * instead of joining when the first item is an object other than an
     * Illuminate Stringable, so an HtmlString (a rendered form or Blade
     * component) leading the list emptied the output.
     *
     * @param  string  $glue
     * @return string
     */
    public static function implodeItems($glue = "\n")
    {
        return collect(self::$items)
            ->map(fn ($item) => (string) $item)
            ->implode($glue);
    }

    public static function css($css)
    {
        self::$css = $css;

        return new static;
    }

    public static function menuCss($css)
    {
        self::$menuCss = $css;

        return new static;
    }

    public static function url($url)
    {
        self::$url = $url;

        return new static;
    }

    public static function id($id)
    {
        self::$id = $id;

        self::$attributes = array_merge(['id' => $id], self::$attributes);

        return new static;
    }

    public static function text($text)
    {
        self::$text = $text;

        return new static;
    }

    public static function attributes($attributes)
    {
        self::$attributes = $attributes;

        return new static;
    }

    public static function data($data)
    {
        self::$data = $data;

        return new static;
    }

    public static function renderWhen($callback)
    {
        if ($callback()) {
            static::process();

            app(HtmlAssets::class)
                ->addScripts(static::scripts())
                ->addJs(static::js())
                ->addStylesheets(static::stylesheets())
                ->addStyles(static::styles());

            return static::render();
        }

        return '';
    }

    public static function render()
    {
        static::process();

        app(HtmlAssets::class)
            ->addScripts(static::scripts())
            ->addJs(static::js())
            ->addStylesheets(static::stylesheets())
            ->addStyles(static::styles());

        return static::$html;
    }

    public static function template()
    {
        return '';
    }

    public static function usingBootstrap5()
    {
        return str_starts_with((string) config('html.bootstrap-version'), '5');
    }

    public static function stylesheets()
    {
        return [];
    }

    public static function scripts()
    {
        return [];
    }

    public static function js()
    {
        return '';
    }

    public static function styles()
    {
        return '';
    }

    /**
     * Attributes whose values are URLs and must pass the scheme check.
     * A constant, because make() resets every static property.
     *
     * @var array<int, string>
     */
    protected const URL_ATTRIBUTES = ['href', 'src', 'action', 'formaction', 'poster', 'cite', 'background'];

    public static function processAttributes($attributes)
    {
        $attributesGroup = array_merge(static::$attributes ?? [], $attributes);

        $attributes = '';

        foreach ($attributesGroup as $key => $value) {
            if (! empty($value)) {
                $element = self::attributeElement($key, $value);

                if ($element !== '' && ! is_null($element)) {
                    $attributes .= ' '.$element;
                }
            }
        }

        return $attributes;
    }

    public static function attributeElement($key, $value)
    {
        // A numeric key is a bare boolean attribute, such as ['required'].
        if (is_numeric($key)) {
            return self::isValidAttributeName($value) ? $value : '';
        }

        if (! self::isValidAttributeName($key)) {
            return '';
        }

        if (is_bool($value) && $key !== 'value') {
            return $value ? $key : '';
        }

        if (is_array($value) && $key === 'class') {
            return 'class="'.self::escapeAttribute(implode(' ', $value)).'"';
        }

        if (in_array(strtolower($key), static::URL_ATTRIBUTES, true)) {
            return $key.'="'.self::safeUrl($value).'"';
        }

        if (! is_null($value)) {
            return $key.'="'.self::escapeAttribute($value).'"';
        }

        return '';
    }

    /**
     * Encode a value for an HTML text node.
     *
     * Strings are escaped. An Htmlable (HtmlString, a Blade slot, a rendered
     * component) is trusted markup and passes through as it is: that is the
     * way to put HTML into a value on purpose. Existing entities are not
     * encoded twice, so a value Blade already escaped renders correctly.
     *
     * @param  mixed  $value
     */
    public static function escape($value): string
    {
        if ($value instanceof Htmlable) {
            return (string) $value->toHtml();
        }

        return self::encode($value);
    }

    /**
     * Encode a value for a quoted HTML attribute.
     *
     * Unlike escape(), an Htmlable gets no bypass: markup never belongs in
     * an attribute value.
     *
     * @param  mixed  $value
     */
    public static function escapeAttribute($value): string
    {
        if ($value instanceof Htmlable) {
            $value = $value->toHtml();
        }

        return self::encode($value);
    }

    /**
     * Encode trusted JavaScript for a double-quoted event handler attribute.
     *
     * The code itself is the developer's, such as onClick('save()'); this
     * only keeps it inside the attribute. Single quotes are left as they
     * are so the handler stays readable.
     *
     * @param  mixed  $value
     */
    public static function escapeHandler($value): string
    {
        if ($value instanceof Htmlable) {
            $value = $value->toHtml();
        }

        if (is_null($value) || is_array($value)) {
            return '';
        }

        return htmlspecialchars((string) $value, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8', false);
    }

    /**
     * Encode a URL for an href or src attribute.
     *
     * Relative URLs and URLs whose scheme is listed in the
     * html.allowed-url-schemes config are kept. Anything else, such as
     * javascript:, vbscript: or data:text/html, is replaced by the fallback.
     * Set $allowDataImages to also accept base64 or inline raster images.
     *
     * @param  mixed  $url
     */
    public static function safeUrl($url, string $fallback = '#', bool $allowDataImages = false): string
    {
        if ($url instanceof Htmlable) {
            $url = $url->toHtml();
        }

        if (is_null($url) || is_array($url) || (is_object($url) && ! method_exists($url, '__toString'))) {
            return self::encode($fallback);
        }

        $url = trim((string) $url);

        if ($url === '') {
            return '';
        }

        // Browsers ignore control characters and whitespace inside a scheme
        // ("java\tscript:"), so strip them before reading it.
        $normalized = strtolower((string) preg_replace('/[\x00-\x20\x7F]+/', '', html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        if (preg_match('/^([a-z][a-z0-9+.\-]*):/', $normalized, $matches)) {
            $scheme = $matches[1];
            $allowed = array_map('strtolower', (array) config('html.allowed-url-schemes', ['http', 'https', 'mailto', 'tel']));

            $isDataImage = $allowDataImages
                && $scheme === 'data'
                && preg_match('/^data:image\/(png|gif|jpe?g|webp|avif|bmp)[;,]/', $normalized);

            if (! in_array($scheme, $allowed, true) && ! $isDataImage) {
                return self::encode($fallback);
            }
        }

        return self::encode($url);
    }

    /**
     * Whether a string is safe to print as an attribute name.
     *
     * @param  mixed  $name
     */
    public static function isValidAttributeName($name): bool
    {
        return is_string($name) && preg_match('/^[A-Za-z_:@][A-Za-z0-9_:.@\-]*$/', $name) === 1;
    }

    /**
     * Reduce a value to characters that cannot leave a CSS declaration.
     *
     * Keeps what colours, lengths, var() and gradients need, and drops
     * ; : quotes < > { } and backslashes.
     *
     * @param  mixed  $value
     */
    public static function cssValue($value): string
    {
        if (is_null($value) || is_array($value)) {
            return '';
        }

        return (string) preg_replace('/[^A-Za-z0-9#%.,()\-_\/+ ]/', '', (string) $value);
    }

    /**
     * Build a CSS url("...") value from a URL that passes the scheme check.
     *
     * Characters that matter to CSS are percent-encoded, so the URL cannot
     * close the url() or the declaration. Returns 'none' for a rejected URL.
     * The result is HTML-encoded and safe in a style attribute.
     *
     * @param  mixed  $url
     */
    public static function cssUrl($url): string
    {
        $safe = html_entity_decode(self::safeUrl($url, '', true), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        if ($safe === '') {
            return 'none';
        }

        $safe = str_replace(
            ['%', '"', "'", '(', ')', '\\', ' ', ';', '<', '>', "\n", "\r", "\t"],
            ['%25', '%22', '%27', '%28', '%29', '%5C', '%20', '%3B', '%3C', '%3E', '', '', ''],
            $safe
        );

        // Undo the double-encoding of escapes that were already in the URL.
        $safe = (string) preg_replace('/%25([0-9A-Fa-f]{2})/', '%$1', $safe);

        return 'url(&quot;'.self::escapeAttribute($safe).'&quot;)';
    }

    /**
     * Encode a value as a quoted JavaScript string literal.
     *
     * The result is single-quoted, includes its quotes, and is safe inside a
     * <script> block and, after escapeAttribute(), an inline event handler.
     *
     * @param  mixed  $value
     */
    public static function jsString($value): string
    {
        if ($value instanceof Htmlable) {
            $value = $value->toHtml();
        }

        $value = is_null($value) || is_array($value) ? '' : (string) $value;

        $json = (string) json_encode(
            $value,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );

        // Both quote characters are \u-escaped inside, so the JSON string can
        // be single-quoted. That keeps it readable in an onclick="..." too.
        return "'".substr($json, 1, -1)."'";
    }

    /**
     * Turn a value into a string that is valid inside a JavaScript identifier.
     *
     * @param  mixed  $value
     */
    public static function jsIdentifier($value): string
    {
        return (string) preg_replace('/[^A-Za-z0-9_$]/', '_', (string) $value);
    }

    /**
     * Accept a JavaScript function name, such as window.app.processFilters.
     *
     * @param  mixed  $value
     */
    public static function jsFunctionName($value): ?string
    {
        if (! is_string($value) || preg_match('/^[A-Za-z_$][A-Za-z0-9_$]*(\.[A-Za-z_$][A-Za-z0-9_$]*)*$/', $value) !== 1) {
            return null;
        }

        return $value;
    }

    /**
     * Reduce an element id to characters that are safe in an attribute, a
     * JavaScript string and a CSS selector. Null and '' stay null.
     *
     * @param  mixed  $value
     */
    public static function safeId($value): ?string
    {
        if (is_null($value) || $value === '' || is_array($value)) {
            return null;
        }

        return (string) preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $value);
    }

    /**
     * HTML-encode a plain value without double-encoding entities.
     *
     * @param  mixed  $value
     */
    protected static function encode($value): string
    {
        if (is_null($value)) {
            return '';
        }

        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        if (is_bool($value)) {
            $value = $value ? '1' : '';
        }

        if (is_array($value) || (is_object($value) && ! method_exists($value, '__toString'))) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        }

        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    }

    public static function toHtml()
    {
        static::process();

        app(HtmlAssets::class)
            ->addScripts(static::scripts())
            ->addJs(static::js())
            ->addStylesheets(static::stylesheets())
            ->addStyles(static::styles());

        return new HtmlString(static::$html);
    }
}
