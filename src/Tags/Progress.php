<?php

namespace Grafite\Html\Tags;

class Progress extends HtmlComponent
{
    public static $now;

    public static $min;

    public static $max;

    public static function now($value)
    {
        self::$now = $value;

        return new static;
    }

    public static function min($value)
    {
        self::$min = $value;

        return new static;
    }

    public static function max($value)
    {
        self::$max = $value;

        return new static;
    }

    public static function process()
    {
        $css = self::escapeAttribute(self::$css);
        $now = is_numeric(self::$now) ? self::$now + 0 : 0;
        $min = is_numeric(self::$min) ? self::$min + 0 : 0;
        $max = is_numeric(self::$max) ? self::$max + 0 : 100;

        self::$html = <<<html
        <div class="progress">
            <div class="progress-bar {$css}" role="progressbar" style="width: {$now}%" aria-valuenow="{$now}" aria-valuemin="{$min}" aria-valuemax="{$max}"></div>
        </div>
html;
    }
}
