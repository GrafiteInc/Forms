<?php

namespace Grafite\Forms\Components;

use Illuminate\Support\HtmlString;
use Illuminate\View\Component;

class Form extends Component
{
    public $content;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($content)
    {
        $this->content = $content;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * An HtmlString, so Blade does not compile the form as a template.
     *
     * @return HtmlString
     */
    public function render()
    {
        return new HtmlString((string) $this->content);
    }
}
