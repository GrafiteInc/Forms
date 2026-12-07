<?php

namespace Grafite\Forms\Services;

use Illuminate\Support\Facades\Schema;

/**
 * Request-scoped memo of table column metadata.
 *
 * Each table's columns are read with a single schema query and the
 * name => type map is kept for the rest of the request (the binding is
 * scoped, so Octane requests and queue jobs each start fresh).
 */
class TableColumns
{
    /**
     * Column type maps keyed by "connection|table".
     *
     * @var array<string, array<string, string>>
     */
    protected $columns = [];

    /**
     * Get an ordered map of column name => column type name for a table.
     *
     * @param  string|null  $connection
     * @param  string  $table  Unprefixed table name
     * @return array<string, string>
     */
    public function columns($connection, $table)
    {
        $connection = $connection ?? config('database.default');
        $key = $connection.'|'.$table;

        if (! isset($this->columns[$key])) {
            $this->columns[$key] = array_column(
                Schema::connection($connection)->getColumns($table),
                'type_name',
                'name'
            );
        }

        return $this->columns[$key];
    }

    /**
     * Forget cached columns: everything, one connection, or one table.
     *
     * @param  string|null  $connection
     * @param  string|null  $table
     * @return void
     */
    public function flush($connection = null, $table = null)
    {
        if (is_null($connection)) {
            $this->columns = [];

            return;
        }

        if (! is_null($table)) {
            unset($this->columns[$connection.'|'.$table]);

            return;
        }

        foreach (array_keys($this->columns) as $key) {
            if (str_starts_with($key, $connection.'|')) {
                unset($this->columns[$key]);
            }
        }
    }
}
