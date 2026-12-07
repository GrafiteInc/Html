<?php

namespace Grafite\Html\Components;

use Grafite\Html\Tags\HtmlComponent as TagComponent;
use InvalidArgumentException;

class Tag extends HtmlComponent
{
    /**
     * A syntactically valid, optionally fully qualified, PHP class name.
     * Checked before any autoloading so path-like strings never reach an
     * autoloader.
     */
    protected const CLASS_NAME_PATTERN = '/^\\\\?[A-Za-z_\x80-\xff][A-Za-z0-9_\x80-\xff]*(\\\\[A-Za-z_\x80-\xff][A-Za-z0-9_\x80-\xff]*)*$/';

    public $component;

    public $data;

    public function __construct($component = null, $data = [])
    {
        $this->component = static::resolveComponent($component);
        $this->data = $data;
    }

    public function render()
    {
        return $this->component::make()->data($this->data)->render();
    }

    /**
     * Only classes that extend Grafite\Html\Tags\HtmlComponent can be
     * rendered. The class name must never come directly from request data.
     *
     * @throws InvalidArgumentException
     */
    protected static function resolveComponent($component): string
    {
        if (
            ! is_string($component)
            || preg_match(static::CLASS_NAME_PATTERN, $component) !== 1
            || ! is_a($component, TagComponent::class, true)
        ) {
            throw new InvalidArgumentException(
                'The tag component must be the name of a class that extends '.TagComponent::class.'.'
            );
        }

        return $component;
    }
}
