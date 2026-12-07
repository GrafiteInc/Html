<?php

namespace Grafite\Html\Tags;

class DropdownItem extends HtmlComponent
{
    public static function process()
    {
        $url = self::safeUrl(self::$url);
        $text = self::escape(self::$text);
        $target = self::escapeAttribute(self::$attributes['target'] ?? '_self');

        self::$html = "<a class=\"dropdown-item\" target=\"$target\" href=\"$url\">$text</a>";
    }
}
