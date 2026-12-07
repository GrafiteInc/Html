<?php

namespace Grafite\Html\Tags;

class FeedItem extends HtmlComponent
{
    public static $icon;

    public static $iconBackground;

    public static $content;

    public static $date;

    public function content($value)
    {
        self::$content = $value;

        return new static;
    }

    public function date($value)
    {
        self::$date = $value;

        return new static;
    }

    public function icon($value, $background)
    {
        self::$icon = $value;
        self::$iconBackground = $background;

        return new static;
    }

    public static function process()
    {
        // The icon and content are trusted markup (the content is the slot).
        $icon = self::$icon ?? '';
        $date = self::escape(self::$date ?? '');
        $iconBackground = self::cssValue(self::$iconBackground ?? '');
        $content = self::$content ?? '';

        self::$html = <<<html
        <div class="feed-item">
            <div class="feed-date">
                $date
            </div>
            <div class="feed-icon" style="background-color: $iconBackground;">
                $icon
            </div>
            <div class="feed-content">
                $content
            </div>
        </div>
html;
    }
}
