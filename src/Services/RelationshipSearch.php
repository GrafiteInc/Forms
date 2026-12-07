<?php

namespace Grafite\Forms\Services;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Builds the JSON results an AsyncHasOne / AsyncHasMany field searches.
 *
 * The package registers no routes: the application owns the endpoint and is
 * responsible for authorising the request and scoping the query, e.g.
 *
 *     Route::get('jobs/search', function (Request $request) {
 *         return RelationshipSearch::respond(Job::query(), $request->q);
 *     })->middleware('auth')->name('jobs.search');
 */
class RelationshipSearch
{
    /**
     * Search a query by its label column and return [{value, label}, ...].
     *
     * @param  EloquentBuilder|Relation|QueryBuilder  $query
     * @param  string|null  $term
     * @param  string  $label  a real column (accessors cannot be searched)
     * @param  string  $value
     * @param  int  $limit
     * @return array
     */
    public static function respond($query, $term, $label = 'name', $value = 'id', $limit = 25)
    {
        $qualify = fn ($column) => ($query instanceof EloquentBuilder || $query instanceof Relation)
            ? $query->qualifyColumn($column)
            : $column;

        $term = trim((string) $term);

        if ($term !== '') {
            // An explicit escape character keeps wildcards in the term literal on every driver.
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
            $wrapped = static::baseQuery($query)->getGrammar()->wrap($qualify($label));

            $query->whereRaw($wrapped." like ? escape '!'", ['%'.$escaped.'%']);
        }

        $columns = array_map($qualify, array_unique([$value, $label]));

        return $query->select($columns)
            ->orderBy($qualify($label))
            ->limit(max(1, (int) $limit))
            ->get()
            ->map(fn ($item) => [
                'value' => data_get($item, $value),
                'label' => data_get($item, $label),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  EloquentBuilder|Relation|QueryBuilder  $query
     * @return QueryBuilder
     */
    protected static function baseQuery($query)
    {
        if ($query instanceof Relation) {
            return $query->getBaseQuery();
        }

        if ($query instanceof EloquentBuilder) {
            return $query->getQuery();
        }

        return $query;
    }
}
