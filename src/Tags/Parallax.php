<?php

namespace Grafite\Html\Tags;

use Illuminate\Support\Str;

class Parallax extends HtmlComponent
{
    public static $image;

    public static $scale;

    public static $delay;

    public static $orientation;

    public static function image($value)
    {
        self::$image = $value;

        return new static;
    }

    public static function scale($value)
    {
        self::$scale = $value;

        return new static;
    }

    public static function delay($value)
    {
        self::$delay = $value;

        return new static;
    }

    public static function orientation($value)
    {
        self::$orientation = $value;

        return new static;
    }

    public static function stylesheets()
    {
        return [];
    }

    public static function scripts()
    {
        return [
            '//cdn.jsdelivr.net/npm/simple-parallax-js@7.0.0/dist/vanilla/simpleParallaxVanilla.umd.js',
        ];
    }

    public static function js()
    {
        $id = self::$id;
        $config = json_encode([
            'scale' => (float) (self::$scale ?? 1.2),
            'delay' => (float) (self::$delay ?? 0.4),
            'orientation' => (string) (self::$orientation ?? 'up'),
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return <<<JS
           document.addEventListener('DOMContentLoaded', (event) => {
                var image = document.getElementById('{$id}');
                new SimpleParallax(image, {$config});
            });
        JS;
    }

    public static function styles()
    {
        return <<<'CSS'

        CSS;
    }

    public static function process()
    {
        self::$id = self::safeId(static::$attributes['id'] ?? 'html_'.Str::uuid());

        $id = self::$id;
        $image = self::safeUrl(self::$image, '', true);
        $css = self::escapeAttribute(self::$css);

        self::$html = <<<HTML
             <img id="{$id}" class="{$css}" src="{$image}">
        HTML;
    }
}
