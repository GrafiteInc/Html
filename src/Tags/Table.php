<?php

namespace Grafite\Html\Tags;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Table extends HtmlComponent
{
    public static $collection;

    public static $keys;

    public static $sortable = null;

    public static $headers;

    public static function collection($value)
    {
        self::$collection = $value;

        return new static;
    }

    public static function keys($value)
    {
        self::$keys = $value;

        return new static;
    }

    public static function sortable($value)
    {
        self::$sortable = $value;

        return new static;
    }

    public static function headers($value)
    {
        self::$headers = $value;

        return new static;
    }

    public static function process()
    {
        $collection = collect(self::$collection ?? []);
        $keys = self::$keys;
        $sortable = self::$sortable;
        $headers = self::$headers;
        $class = self::escapeAttribute(self::$css ?? 'table');
        $body = '';

        // Handles Eloquent Models
        if ($collection->first() instanceof Model) {
            $keys = $collection->first()->htmlTableHeaders ?? [];

            if (empty($keys)) {
                $keys = collect($collection->first()->getAttributes())->keys();
            }

            $body = $collection->map(function ($item) use ($keys) {
                $attributes = '';

                foreach ($keys as $key) {
                    $class = (collect($keys)->last() === $key) ? 'class="text-right"' : '';
                    $value = self::escape($item->$key ?? 'N/A');
                    $attributes .= "<td {$class}>{$value}</td>";
                }

                return "<tr>{$attributes}</tr>";
            })->implode('');
        }

        // Its not a collection of models
        if (! $collection->first() instanceof Model) {
            if (! is_object($collection->first())) {
                $body = $collection->map(function ($item, $key) use ($keys) {
                    $attributes = '';

                    $title = self::escape((string) Str::of($keys[$key] ?? $key)->title()->replace('_', ' '));
                    $value = self::escape($item);

                    $attributes .= "<td>{$title}</td>";
                    $attributes .= "<td class=\"text-right\">{$value}</td>";

                    return "<tr>{$attributes}</tr>";
                })->implode('');
            }

            if (is_object($collection->first())) {
                if (empty($keys)) {
                    $keys = get_object_vars($collection->first());
                    $keys = array_keys($keys);
                }

                $body = $collection->map(function ($item) use ($keys) {
                    $attributes = '';

                    foreach ($keys as $key) {
                        $class = (collect($keys)->last() === $key) ? 'class="text-right"' : '';
                        $value = self::escape($item->$key ?? null);
                        $attributes .= "<td {$class}>{$value}</td>";
                    }

                    return "<tr>{$attributes}</tr>";
                })->implode('');
            }
        }

        if (empty($headers)) {
            $headers = $keys;
        }

        // Transform header text to cleaner text
        $headers = collect($headers)->map(function ($field, $item) use ($headers, $sortable) {
            $value = (string) Str::of($item)->title()->replace('_', ' ');

            $headerValue = self::escape($value);

            if ($sortable) {
                $headerValue = SortTextWithIcon::make()->text($value)->field($field)->onClick($sortable)->render();
            }

            $class = (collect($headers)->last() === $item) ? 'class="text-right"' : '';

            return "<th {$class}>{$headerValue}</th>";
        })->implode('');

        self::$html = "<table class=\"{$class}\">{$headers}{$body}</table>";
    }
}
