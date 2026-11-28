<?php

namespace Grafite\Forms\Components;

use Illuminate\Support\HtmlString;
use Illuminate\View\Component;

class FormBase extends Component
{
    public $form;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($form)
    {
        $this->form = $form;
    }

    /**
     * Get the view / forms that represent the component.
     *
     * An HtmlString, so Blade does not compile the form as a template.
     *
     * @return HtmlString
     */
    public function render()
    {
        return new HtmlString((string) app($this->form)->make());
    }
}
