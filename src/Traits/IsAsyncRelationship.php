<?php

namespace Grafite\Forms\Traits;

use InvalidArgumentException;

/**
 * Shared options for relationship fields that search their options remotely.
 *
 * The field renders only the currently selected records, and fetches the
 * rest from a JSON endpoint the application provides, given by either:
 * - `route`: a named route (with optional `route_params`), or
 * - `url`: a plain URL.
 *
 * The endpoint receives the search term as `?q=` (see `search_param`) and
 * returns `[{"value": 1, "label": "Name"}, ...]`, for example by returning
 * RelationshipSearch::respond(Model::query(), $request->q) from a controller.
 *
 * Other options:
 * - `min_chars`: characters typed before searching (default 2)
 * - `search_param`: query string key for the term (default "q")
 * - `search_placeholder`: placeholder for the search input
 */
trait IsAsyncRelationship
{
    protected static function getOptions()
    {
        return [
            'async' => true,
        ];
    }

    protected static function fieldOptions()
    {
        return [
            'async',
            'route',
            'route_params',
            'url',
            'min_chars',
            'search_param',
            'search_placeholder',
        ];
    }

    /**
     * Data shared by the async relationship scripts.
     *
     * @param  array  $options
     * @return array
     */
    protected static function asyncRelationshipData($options)
    {
        return [
            'url' => static::asyncRelationshipUrl($options),
            'minChars' => (int) ($options['min_chars'] ?? 2),
            'searchParam' => $options['search_param'] ?? 'q',
            'placeholder' => $options['search_placeholder'] ?? 'Search...',
        ];
    }

    /**
     * Resolve the search endpoint URL.
     *
     * @param  array  $options
     * @return string
     */
    protected static function asyncRelationshipUrl($options)
    {
        if (! empty($options['url'])) {
            return $options['url'];
        }

        if (! empty($options['route'])) {
            return route($options['route'], $options['route_params'] ?? []);
        }

        throw new InvalidArgumentException('Async relationship fields need a `route` or `url` option for an endpoint that returns JSON search results.');
    }
}
