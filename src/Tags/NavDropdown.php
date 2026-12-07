<?php

namespace Grafite\Html\Tags;

class NavDropdown extends HtmlComponent
{
    public static function process()
    {
        $text = self::escape(self::$text);
        // Items are rendered dropdown entries: trusted markup.
        $items = self::implodeItems();

        self::$html = <<<html
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" data-toggle="dropdown" data-bs-toggle="dropdown" href="#" role="button" aria-expanded="false">$text</a>
            <div class="dropdown-menu">
                $items
            </div>
        </li>
html;
    }
}
