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

    protected function compileStyles($type, $nonce)
    {
        $nonce = $nonce ? ' nonce="'.e($nonce, false).'"' : '';
        $output = '';

        if (in_array($type, ['all', 'styles'])) {
            $output .= implode("\n", array_unique($this->stylesheets));
            $styles = implode("\n", array_unique($this->styles));

            if (app()->environment('production')) {
                $minifierCSS = new CSS;
                $styles = $minifierCSS->add($styles)->minify();
            }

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
            $js = implode("\n", array_unique($this->js));

            if (app()->environment('production')) {
                $minifierJS = new JS;
                $js = $minifierJS->add($js)->minify();
            }

            $function = "window.HtmlJS = () => { {$js} };";

            $output .= "<!-- Html Scripts -->\n<script type=\"module\" {$nonce}>\n {$function}\n window.HtmlJS();\n</script>\n";
        }

        return $output;
    }
}
