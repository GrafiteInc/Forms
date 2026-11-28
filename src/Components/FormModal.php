<?php

namespace Grafite\Forms\Components;

use Illuminate\Support\HtmlString;
use Illuminate\View\Component;

class FormModal extends Component
{
    public $payload;

    public $triggerContent;

    public $triggerClass;

    public $route;

    public $method;

    public $message;

    public $content;

    public $options;

    public $disableOnSubmit;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct(
        $route,
        $method = 'post',
        $content = '',
        $message = '',
        $payload = [],
        $options = [],
        $triggerContent = 'Trigger',
        $triggerClass = null,
        $disableOnSubmit = false
    ) {
        $this->route = $route;
        $this->method = $method;
        $this->message = $message;
        $this->content = $content;
        $this->payload = $payload;
        $this->options = $options;
        $this->triggerContent = $triggerContent;
        $this->triggerClass = $triggerClass;
        $this->disableOnSubmit = $disableOnSubmit;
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
        $form = form();

        return new HtmlString((string) $form->payload($this->payload)
            ->setModal($this->triggerContent, $this->triggerClass, $this->message)
            ->action($this->method, $this->route, $this->content, $this->options, true, $this->disableOnSubmit));
    }
}
