<?php

namespace Grafite\Forms\Fields;

/**
 * A multiple relationship select that renders only the selected records and
 * searches the rest remotely with Choices.js.
 */
class AsyncHasMany extends AsyncHasOne
{
    protected static function getAttributes()
    {
        return [
            'multiple' => true,
        ];
    }
}
