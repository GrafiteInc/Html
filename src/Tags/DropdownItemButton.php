<?php

namespace Grafite\Html\Tags;

class DropdownItemButton extends HtmlComponent
{
    public static function process()
    {
        // onClick is trusted JavaScript from the developer; it is only
        // encoded so it cannot leave the attribute.
        $onClick = self::escapeHandler(self::$onClick);
        $text = self::escape(self::$text);

        self::$html = "<button class=\"dropdown-item\" onclick=\"$onClick\">$text</button>";
    }
}
