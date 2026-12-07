<?php

namespace Grafite\Html\Tags;

use Illuminate\Support\Str;

class Map extends HtmlComponent
{
    public static $marker;

    public static $center = [36.668419, -41.176225];

    public static $bubbles;

    public static $zoom = 3;

    public static $maxZoom = 16;

    public static $minZoom = 16;

    public static $skin = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';

    public static function skin($value)
    {
        self::$skin = $value;

        return new static;
    }

    public static function bubbles($array)
    {
        foreach ($array as $bubble) {
            $var = 'bubbles_'.Str::random();
            $x = (float) $bubble['x'];
            $y = (float) $bubble['y'];
            $color = self::jsString($bubble['color'] ?? 'var(--bs-primary)');
            $fill = self::jsString($bubble['fill'] ?? 'var(--bs-primary)');
            $opacity = (float) ($bubble['opacity'] ?? 1.0);
            $radius = (float) ($bubble['radius'] ?? 10);
            $tooltip = $bubble['tooltip'] ?? null;
            // click is trusted JavaScript from the developer.
            $click = $bubble['click'] ?? null;

            self::$bubbles .= "var {$var} = L.circle([{$x}, {$y}], {
                color: {$color},
                    fillColor: {$fill},
                    fillOpacity: {$opacity},
                    radius: {$radius}
                }).addTo(map); ";

            if (! is_null($tooltip)) {
                self::$bubbles .= " {$var}.bindPopup(".self::popup($tooltip).').openPopup();';
            }

            if (! is_null($click)) {
                self::$bubbles .= " {$var}.on('click', function () { {$click}; });";
            }
        }

        return new static;
    }

    /**
     * Leaflet renders popup content as HTML: escape a plain value (an
     * Htmlable stays markup), then encode it as a JavaScript string.
     *
     * @param  mixed  $tooltip
     */
    protected static function popup($tooltip): string
    {
        return self::jsString(self::escape($tooltip));
    }

    public static function zoom($value)
    {
        self::$zoom = $value;

        return new static;
    }

    public static function maxZoom($value)
    {
        self::$maxZoom = $value;

        return new static;
    }

    public static function minZoom($value)
    {
        self::$minZoom = $value;

        return new static;
    }

    public static function center($x, $y)
    {
        self::$center = [$x, $y];

        return new static;
    }

    public static function marker($x, $y, $tooltip = null, $click = null)
    {
        $var = 'marker_'.Str::random();

        $x = (float) $x;
        $y = (float) $y;

        self::$marker = "var {$var} = L.marker([{$x}, {$y}]).addTo(map);";

        if (! is_null($tooltip)) {
            self::$marker .= " {$var}.bindPopup(".self::popup($tooltip).').openPopup();';
        }

        if (! is_null($click)) {
            self::$marker .= " {$var}.on('click', function () { {$click}; });";
        }

        return new static;
    }

    public static function stylesheets()
    {
        return [
            '//unpkg.com/leaflet@1.9.4/dist/leaflet.css',
        ];
    }

    public static function scripts()
    {
        return [
            '//unpkg.com/leaflet@1.9.4/dist/leaflet.js',
        ];
    }

    public static function js()
    {
        $id = self::$id;
        $marker = self::$marker;
        $center = json_encode(array_map('floatval', (array) self::$center));
        $skin = self::jsString(self::$skin);
        $zoom = (int) (self::$zoom ?? 3);
        $maxZoom = (int) (self::$maxZoom ?? 16);
        $minZoom = (int) (self::$minZoom ?? 16);
        $bubbles = self::$bubbles;

        return <<<JS
           document.addEventListener('DOMContentLoaded', (event) => {
                var map = L.map('{$id}').setView({$center}, $zoom);
                L.tileLayer({$skin}, {
                    maxZoom: $maxZoom,
                    minZoom: $minZoom,
                    attribution: '&copy; <a href="http://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                }).addTo(map);

                {$marker}
                {$bubbles}
            });
        JS;
    }

    public static function styles()
    {
        return <<<'CSS'
            .leaflet-map {
                min-height: 400px;
            }
        CSS;
    }

    public static function process()
    {
        self::$id = self::safeId(static::$attributes['id'] ?? 'html_'.Str::uuid());

        $id = self::$id;

        self::$html = "<div id=\"{$id}\" class=\"leaflet-map\"></div>";
    }
}
