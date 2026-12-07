<?php

namespace Grafite\Html\Tags;

class Fathom extends HtmlComponent
{
    public static function process()
    {
        $key = self::escapeAttribute(config('services.fathom.key'));

        self::$html = <<<HTML
<script src="https://cdn.usefathom.com/script.js" data-site="{$key}" defer></script>
HTML;
    }
}
