<?php

namespace Grafite\Forms\Components;

use Illuminate\Support\HtmlString;
use Illuminate\View\Component;

class FormSearch extends Component
{
    public $index;

    public $route;

    public $content;

    public $placeholder;

    public $method;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct(
        $index,
        $route,
        $content = '',
        $placeholder = '',
        $method = 'post'
    ) {
        $this->index = $index;
        $this->route = $route;
        $this->method = $method;
        $this->content = $content;
        $this->placeholder = $placeholder;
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
        return new HtmlString((string) $this->index->search(
            $this->route,
            $this->placeholder,
            $this->content,
            $this->method
        ));
    }
}
