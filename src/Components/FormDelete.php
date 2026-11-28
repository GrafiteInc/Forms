<?php

namespace Grafite\Forms\Components;

use Illuminate\Support\HtmlString;
use Illuminate\View\Component;

class FormDelete extends Component
{
    public $confirm;

    public $confirmMessage;

    public $confirmMethod;

    public $form;

    public $item;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct(
        $form,
        $item,
        $confirm = false,
        $confirmMessage = 'Are you sure you want to delete this item?',
        $confirmMethod = 'confirm'
    ) {
        $this->item = $item;
        $this->form = $form;
        $this->confirm = $confirm;
        $this->confirmMessage = $confirmMessage;
        $this->confirmMethod = $confirmMethod;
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
        $form = app($this->form);

        if ($this->confirm) {
            $form->confirm($this->confirmMessage, $this->confirmMethod);
        }

        return new HtmlString((string) $form->delete($this->item));
    }
}
