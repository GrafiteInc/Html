<?php

namespace Grafite\Html\Tags;

class Admonition extends HtmlComponent
{
    public static $body;

    public static $title;

    public static $icon;

    public static $color;

    public static function body($value)
    {
        self::$body = $value;

        return new static;
    }

    public static function title($value)
    {
        self::$title = $value;

        return new static;
    }

    public static function icon($value)
    {
        self::$icon = $value;

        return new static;
    }

    public static function color($value)
    {
        self::$color = $value;

        return new static;
    }

    public static function process()
    {
        // The body is trusted markup (the component slot).
        $body = self::$body;
        $title = self::escape(self::$title);
        $color = self::escapeAttribute(self::$color);
        $icon = self::escapeAttribute(self::$icon);

        $bodyHtml = ($body) ? $body : '';
        $iconHtml = ($icon) ? "<i class=\"fa fa-$icon\"></i>" : '';
        $titleHtml = ($title) ? "<span class=\"card-title\">$iconHtml $title</span>" : '';

        self::$html = <<<html
        <div class="card shadow-sm border-$color mb-3">
            <div class="card-header bg-$color text-white border-0">
                $titleHtml
            </div>
            <div class="card-body">
                $bodyHtml
            </div>
        </div>
html;
    }
}
