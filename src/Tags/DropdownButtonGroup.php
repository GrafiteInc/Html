<?php

namespace Grafite\Html\Tags;

use Illuminate\Support\Str;

class DropdownButtonGroup extends HtmlComponent
{
    public static function process()
    {
        $id = self::safeId(static::$attributes['id'] ?? 'html_'.Str::uuid());
        $css = self::escapeAttribute(self::$css);
        $menuCss = self::escapeAttribute(self::$menuCss);
        $text = self::escape(self::$text);
        // Items are rendered dropdown entries: trusted markup.
        $items = self::implodeItems();

        self::$html = <<<html
    <div class="btn-group">
        <a class="btn dropdown-toggle $css" href="#" role="button" id="$id" data-toggle="dropdown" data-bs-toggle="dropdown" aria-expanded="false">
            $text
        </a>
        <div class="dropdown-menu $menuCss" aria-labelledby="$id">
            $items
        </div>
    </div>
html;
    }
}
