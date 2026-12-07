<?php

namespace Grafite\Html\Tags;

class SortTextWithIcon extends HtmlComponent
{
    public static $field;

    public static function field($field)
    {
        self::$field = $field;

        return new static;
    }

    public static function process()
    {
        $icon = 'fa-sort';
        $direction = (request()->field_order === 'asc') ? 'desc' : 'asc';

        if (request()->field === self::$field && ! is_null(self::$field)) {
            $icon = (request()->field_order === 'asc') ? 'fa-sort-up' : 'fa-sort-down';
        }

        $icon = (! is_null(self::$field)) ? "<span class=\"fa {$icon}\"></span>" : '';
        $text = self::escape(self::$text);
        $onClick = '';

        // onClick names a JavaScript function; anything else is dropped.
        $function = self::jsFunctionName(self::$onClick);

        if ($function) {
            // A validated name plus jsString() literals holds no " < > or &,
            // so it is already safe in a double-quoted attribute.
            $handler = $function.'('.self::jsString(self::$field).', '.self::jsString($direction).')';
            $onClick = ' onclick="'.$handler.'"';
        }

        self::$html = "<span class=\"html-component-pointer\"{$onClick}>{$text} {$icon}</span>";
    }

    public static function styles()
    {
        return <<<'styles'
            .html-component-pointer {
                cursor: pointer;
            }
styles;
    }
}
