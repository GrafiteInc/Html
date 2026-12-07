<?php

namespace Grafite\Html\Components\Concerns;

use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;

/**
 * Keeps Blade from compiling a component's output as a template.
 *
 * A Blade component whose render() returns a string, or a closure that
 * returns a string, has that string compiled as a Blade template. Any Blade
 * syntax in the output, such as a saved value of `{{ 7 * 191 }}` in a slot or
 * attribute, would then run as PHP. This wraps the output in an HtmlString,
 * which Blade echoes as it is.
 *
 * A component that returns a View still renders that view.
 */
trait RendersHtmlString
{
    /**
     * Resolve the component's output without compiling it as Blade.
     *
     * @return View|Htmlable|Closure
     */
    public function resolveView()
    {
        $view = $this->render();

        if ($view instanceof Closure) {
            return function (array $data = []) use ($view) {
                return $this->toHtmlString($view($data));
            };
        }

        return $this->toHtmlString($view);
    }

    /**
     * Wrap rendered output in an HtmlString, leaving views alone.
     *
     * @param  mixed  $output
     * @return View|Htmlable
     */
    protected function toHtmlString($output)
    {
        if ($output instanceof View || $output instanceof Htmlable) {
            return $output;
        }

        return new HtmlString((string) $output);
    }

    /**
     * The component's slot as trusted markup, or null when it is blank.
     *
     * Tags escape plain strings, so slot content written in the Blade
     * template is handed over as an HtmlString to keep it as markup.
     *
     * @return HtmlString|null
     */
    protected function slot(array $data)
    {
        $slot = $data['slot'] ?? null;

        if (is_null($slot)) {
            return null;
        }

        $html = $slot instanceof Htmlable ? $slot->toHtml() : (string) $slot;

        return trim((string) $html) === '' ? null : new HtmlString((string) $html);
    }
}
