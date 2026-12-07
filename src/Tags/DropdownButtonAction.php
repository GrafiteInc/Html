<?php

namespace Grafite\Html\Tags;

use Illuminate\Support\Str;

class DropdownButtonAction extends HtmlComponent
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
            <div class="btn-group" role="group">
                <button type="button" class="btn $css">$text</button>
                <button type="button" class="btn $css dropdown-toggle dropdown-toggle-split" data-toggle="dropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="sr-only">Toggle Dropdown</span>
                </button>
                <div class="dropdown-menu $menuCss" aria-labelledby="$id">
                    $items
                </div>
            </div>
html;
    }
}
