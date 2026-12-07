<?php

namespace Grafite\Html\Components;

use Grafite\Html\Components\Concerns\RendersHtmlString;
use Grafite\Html\Tags\HtmlComponent as Tag;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class ListGroupItem extends Component
{
    use RendersHtmlString;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct(public $href, public $content = null) {}

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|\Closure|string
     */
    public function render()
    {
        return function (array $data) {
            $active = '';

            if (empty($this->content)) {
                $this->content = $this->slot($data);
            }

            if (request()->url() === $this->href) {
                $active = 'active';
            }

            $href = Tag::safeUrl($this->href);
            $content = Tag::escape($this->content);

            return "<a href=\"{$href}\" class=\"list-group-item list-group-item-action{$active}\">{$content}</a>\n";
        };
    }
}
