<?php

namespace Grafite\Html;

use MatthiasMullie\Minify\CSS;
use MatthiasMullie\Minify\JS;

class HtmlAssets
{
    public $stylesheets = [];

    public $scripts = [];

    public $styles = [];

    public $js = [];

    /**
     * Most minified fragments kept in the in-process memo.
     */
    const MINIFY_MEMO_LIMIT = 500;

    /**
     * Minified inline fragments, keyed by type and content hash.
     *
     * Static on purpose: under Octane and queue workers it lives as long
     * as the worker, so an unchanged fragment is minified only once.
     *
     * @var array<string, string>
     */
    protected static array $minified = [];

    /**
     * Render the form assets
     *
     * @return string
     */
    public function render($type = 'all', $nonce = false)
    {
        $output = '';

        $output .= $this->compileStyles($type, $nonce);
        $output .= $this->compileScripts($type, $nonce);

        return $output;
    }

    /**
     * Add field stylesheets to a form
     *
     * @param  array  $stylesheets
     * @return self
     */
    public function addStylesheets($stylesheets)
    {
        foreach ($stylesheets as $sheet) {
            $this->stylesheets[] = '<link href="'.e($sheet, false).'" rel="stylesheet">';
        }

        return $this;
    }

    /**
     * Add field scripts to a form
     *
     * @param  array  $scripts
     * @return self
     */
    public function addScripts($scripts)
    {
        foreach ($scripts as $script) {
            $this->scripts[] = '<script src="'.e($script, false).'"></script>';
        }

        return $this;
    }

    /**
     * Add field Styles code to a form
     *
     * @param  string  $styles
     * @return self
     */
    public function addStyles($styles)
    {
        if (! is_null($styles)) {
            $this->styles[] = $styles;
        }

        return $this;
    }

    /**
     * Add field JS code to a form
     *
     * @param  string  $js
     * @return self
     */
    public function addJs($js)
    {
        if (! is_null($js)) {
            $this->js[] = $js;
        }

        return $this;
    }

    /**
     * Add JS code once, under a key, no matter how often it is requested.
     *
     * Use it for code every instance of a component shares, such as a
     * runtime or a data definition. A callable is only invoked the first
     * time, so expensive work (reading a file) is skipped for repeats.
     * The keys live as long as the assets do, so reset() clears them too.
     *
     * @param  string|callable  $js
     * @return self
     */
    public function addJsOnce(string $key, $js)
    {
        if (array_key_exists($key, $this->js)) {
            return $this;
        }

        // A string is always code, even one that names a PHP function.
        $js = ! is_string($js) && is_callable($js) ? $js() : $js;

        if (! is_null($js)) {
            $this->js[$key] = $js;
        }

        return $this;
    }

    /**
     * Clear all collected assets.
     *
     * Call this only once every asset has been emitted, for example
     * between separate documents rendered in the same request or job.
     * Never call it between @htmlStyles and @htmlScripts.
     *
     * @return self
     */
    public function reset()
    {
        $this->stylesheets = [];
        $this->scripts = [];
        $this->styles = [];
        $this->js = [];

        return $this;
    }

    /**
     * Clear the memo of minified fragments.
     */
    public static function flushMinified(): void
    {
        static::$minified = [];
    }

    /**
     * Inline assets are minified only when html.minify-assets is on. It is
     * off by default because minifying runs on the request path and most
     * fragments are built per component instance.
     */
    protected function shouldMinify(): bool
    {
        return (bool) config('html.minify-assets', false);
    }

    /**
     * Minify each unique fragment once and join the results.
     *
     * @param  string  $type  css or js
     * @param  array<int, string>  $fragments
     */
    protected function minifyFragments(string $type, array $fragments): string
    {
        $output = [];

        foreach (array_unique($fragments) as $fragment) {
            if (trim($fragment) === '') {
                continue;
            }

            $key = $type.':'.hash('xxh128', $fragment);

            if (! array_key_exists($key, static::$minified)) {
                $minifier = $type === 'css' ? new CSS : new JS;
                static::$minified[$key] = $minifier->add($fragment)->minify();

                while (count(static::$minified) > static::MINIFY_MEMO_LIMIT) {
                    unset(static::$minified[array_key_first(static::$minified)]);
                }
            }

            $output[] = static::$minified[$key];
        }

        // Fragments are minified apart, so end each JS statement explicitly
        // rather than relying on automatic semicolon insertion across them.
        return implode($type === 'js' ? ";\n" : "\n", $output);
    }

    protected function compileStyles($type, $nonce)
    {
        $nonce = $nonce ? ' nonce="'.e($nonce, false).'"' : '';
        $output = '';

        if (in_array($type, ['all', 'styles'])) {
            $output .= implode("\n", array_unique($this->stylesheets));
            $styles = $this->shouldMinify()
                ? $this->minifyFragments('css', $this->styles)
                : implode("\n", array_unique($this->styles));

            $output .= "<!-- Html Styles -->\n<style {$nonce}>\n{$styles}\n</style>\n";
        }

        return $output;
    }

    protected function compileScripts($type, $nonce)
    {
        $nonce = $nonce ? ' nonce="'.e($nonce, false).'"' : '';
        $output = '';

        if (in_array($type, ['all', 'scripts'])) {
            $output .= implode("\n", array_unique($this->scripts));
            $js = $this->shouldMinify()
                ? $this->minifyFragments('js', $this->js)
                : implode("\n", array_unique($this->js));

            $function = "window.HtmlJS = () => { {$js} };";

            $output .= "<!-- Html Scripts -->\n<script type=\"module\" {$nonce}>\n {$function}\n window.HtmlJS();\n</script>\n";
        }

        return $output;
    }
}
