<?php

namespace Grafite\Html\Components;

use Grafite\Html\Components\Concerns\RendersHtmlString;
use Grafite\Html\Tags\NavButton as NavButtonTag;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class NavButton extends Component
{
    use RendersHtmlString;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct(
        public $onClick = '',
        public $css = '',
        public $content = null
    ) {}

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|\Closure|string
     */
    public function render()
    {
        return function (array $data) {
            if (empty($this->content)) {
                $this->content = (string) $data['slot'];
            }

            return NavButtonTag::make()
                ->onClick($this->onClick)
                ->css($this->css)
                ->text($this->content)
                ->render();
        };
    }
}
