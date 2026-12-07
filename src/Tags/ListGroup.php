<?php

namespace Grafite\Html\Tags;

use Illuminate\Contracts\Support\Htmlable;

class ListGroup extends HtmlComponent
{
    public static function process()
    {
        $links = self::processLinks(self::$items);

        self::$html = <<<html
        <div class="list-group">
            $links
        </div>
html;
    }

    public static function processLinks($links)
    {
        $steps = '';
        $active = '';

        foreach ($links as $title => $link) {
            // Rendered children (such as a Blade slot of list group items)
            // are trusted markup.
            if ($link instanceof Htmlable) {
                $steps .= $link->toHtml()."\n";

                continue;
            }

            if (request()->url() === $link) {
                $active = 'active';
            }

            $href = self::safeUrl($link);
            $text = self::escape($title);

            $steps .= "<a href=\"{$href}\" class=\"list-group-item list-group-item-action{$active}\">{$text}</a>\n";
        }

        return $steps;
    }
}
