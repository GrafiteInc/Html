<?php

namespace Grafite\Html\Components;

use Grafite\Html\Components\Concerns\RendersHtmlString;
use Grafite\Html\Tags\ListGroup as ListGroupTag;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class ListGroup extends Component
{
    use RendersHtmlString;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct(
        public $items = [],
    ) {}

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|\Closure|string
     */
    public function render()
    {
        return function (array $data) {
            if (empty($this->items)) {
                $this->items = array_filter([$this->slot($data)]);
            }

            return ListGroupTag::make()->items($this->items)->render();
        };
    }
}
