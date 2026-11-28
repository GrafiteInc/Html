<?php

namespace Grafite\Html\Components;

use Grafite\Html\Components\Concerns\RendersHtmlString;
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
                $this->content = (string) $data['slot'];
            }

            if (request()->url() === $this->href) {
                $active = 'active';
            }

            return "<a href=\"{$this->href}\" class=\"list-group-item list-group-item-action{$active}\">{$this->content}</a>\n";

        };
    }
}
