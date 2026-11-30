<?php

namespace Grafite\Html\Tags;

use Grafite\Html\HtmlAssets;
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

    public static function processAttributes($attributes)
    {
        $attributesGroup = array_merge(static::$attributes, $attributes);

        $attributes = '';

        foreach ($attributesGroup as $key => $value) {
            if (! empty($value)) {
                $attributes .= ' '.self::attributeElement($key, $value);
            }
        }

        return $attributes;
    }

    public static function attributeElement($key, $value)
    {
        if (is_numeric($key)) {
            return $value;
        }

        if (is_bool($value) && $key !== 'value') {
            return $value ? $key : '';
        }

        if (is_array($value) && $key === 'class') {
            return 'class="'.implode(' ', $value).'"';
        }

        if (! is_null($value)) {
            return $key.'="'.e($value, false).'"';
        }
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
