<?php

namespace Grafite\Html\Tags;

use Tempest\Highlight\Highlighter;
use Tempest\Highlight\Themes\InlineTheme;

class Code extends HtmlComponent
{
    public static $body = '';

    public static $language = 'php';

    public static function body($value)
    {
        self::$body = $value;

        return new static;
    }

    public static function language($value)
    {
        self::$language = $value;

        return new static;
    }

    public static function process()
    {
        $body = self::$body ?? '';
        $language = self::$language ?? 'php';

        $themePath = dirname((new \ReflectionClass(Highlighter::class))->getFileName()).'/Themes/Css/highlight-light-lite.css';

        $highlighter = new Highlighter(new InlineTheme($themePath));

        $code = $highlighter->parse($body, $language);

        self::$html = <<<html
        <pre class="border rounded p-3 bg-body-tertiary">{$code}</pre>
html;
    }
}
