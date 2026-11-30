<?php

namespace Grafite\Html\Components;

use Grafite\Html\Tags\CookieConsent as CookieConsentTag;

class CookieConsent extends HtmlComponent
{
    /**
     * Properties passed to the tag setter of the same name when set.
     */
    protected const SETTERS = [
        'id',
        'css',
        'title',
        'policyUrl',
        'policyText',
        'position',
        'floatingButton',
        'floatingLabel',
        'acceptText',
        'rejectText',
        'customizeText',
        'saveText',
        'preferencesTitle',
        'preferencesText',
        'categories',
    ];

    public $title;

    public $policyUrl;

    public $policyText;

    public $position;

    public $floatingButton;

    public $floatingLabel;

    public $acceptText;

    public $rejectText;

    public $customizeText;

    public $saveText;

    public $preferencesTitle;

    public $preferencesText;

    public $categories;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct(
        $id = null,
        $css = null,
        $text = null,
        $title = null,
        $policyUrl = null,
        $policyText = null,
        $position = null,
        $floatingButton = null,
        $floatingLabel = null,
        $acceptText = null,
        $rejectText = null,
        $customizeText = null,
        $saveText = null,
        $preferencesTitle = null,
        $preferencesText = null,
        $categories = null,
    ) {
        $this->id = $id;
        $this->css = $css;
        $this->text = $text;
        $this->title = $title;
        $this->policyUrl = $policyUrl;
        $this->policyText = $policyText;
        $this->position = $position;
        $this->floatingButton = $floatingButton;
        $this->floatingLabel = $floatingLabel;
        $this->acceptText = $acceptText;
        $this->rejectText = $rejectText;
        $this->customizeText = $customizeText;
        $this->saveText = $saveText;
        $this->preferencesTitle = $preferencesTitle;
        $this->preferencesText = $preferencesText;
        $this->categories = $categories;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return function (array $data) {
            $tag = CookieConsentTag::make()
                ->text($this->text ?? $data['slot'] ?? null);

            foreach (self::SETTERS as $property) {
                if ($this->{$property} !== null) {
                    $tag->{$property}($this->{$property});
                }
            }

            return $tag->render();
        };
    }
}
