<?php

namespace Grafite\Html\Tags;

use Illuminate\Support\Str;

class Lightbox extends HtmlComponent
{
    public static $gallery;

    public static $thumbnailCss;

    public static function gallery($value)
    {
        self::$gallery = $value;

        return new static;
    }

    public static function thumbnailCss($value)
    {
        self::$thumbnailCss = $value;

        return new static;
    }

    public static function stylesheets()
    {
        return [];
    }

    public static function scripts()
    {
        return [
            '//cdn.jsdelivr.net/npm/fslightbox@3.8.0/index.min.js',
        ];
    }

    public static function js()
    {
        $id = self::$id;
        $gallery = self::$gallery;

        return <<<'JS'
           document.addEventListener('DOMContentLoaded', (event) => {
                refreshFsLightbox();
            });
        JS;
    }

    public static function styles()
    {
        return <<<'CSS'

        CSS;
    }

    public static function process()
    {
        self::$id = self::safeId(static::$attributes['id'] ?? 'html_'.Str::uuid());
        self::$gallery = self::$gallery ?? 'lightbox_'.Str::uuid();

        $id = self::$id;
        $html = '<div id="'.$id.'" class="lightbox-gallery">';
        $gallery = self::escapeAttribute(self::$gallery);
        $items = self::$items ?? [];
        $thumbnailCss = self::escapeAttribute(self::$thumbnailCss);

        foreach ($items as $key => $item) {
            $href = self::safeUrl($item, '', true);

            $html .= "<a class='lightbox-image-container' href='{$href}' data-fslightbox='{$gallery}'>
                <img class='{$thumbnailCss}' src='{$href}'>
            </a>";
        }

        $html .= '</div>';

        self::$html = $html;
    }
}
