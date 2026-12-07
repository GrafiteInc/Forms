<?php

namespace Grafite\Forms\Fields\Bootstrap;

/**
 * A multiple TomSelect relationship select that renders only the selected
 * records and loads the rest remotely.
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
