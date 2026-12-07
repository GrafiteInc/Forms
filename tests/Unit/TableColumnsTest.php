<?php

namespace Tests\Unit;

use Grafite\Forms\Services\FormMaker;
use Grafite\Forms\Services\TableColumns;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TableColumnsTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('database.connections.prefixed', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => 'pre_',
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::connection('testbench')->create('wide_records', function (Blueprint $table) {
            $table->increments('id');

            for ($i = 1; $i <= 40; $i++) {
                $table->string('column_'.$i)->nullable();
            }
        });
    }

    /**
     * Count queries run on a connection while the callback executes.
     */
    protected function countQueries(callable $callback, $connection = 'testbench')
    {
        $count = 0;

        // Each call registers its own listener with its own counter, so
        // listeners from earlier calls don't affect this measurement.
        DB::connection($connection)->listen(function () use (&$count) {
            $count++;
        });

        $callback();

        return $count;
    }

    public function test_query_count_does_not_scale_with_column_count()
    {
        $narrow = $this->countQueries(function () {
            app(FormMaker::class)->setConnection('testbench')->getTableColumns('entries');
        });

        // Fresh scope so the wide table is not answered from the memo.
        app(TableColumns::class)->flush();

        $wide = $this->countQueries(function () {
            $columns = app(FormMaker::class)->setConnection('testbench')->getTableColumns('wide_records');

            $this->assertCount(40, $columns);
        });

        $this->assertGreaterThan(0, $narrow);
        $this->assertSame($narrow, $wide);
    }

    public function test_columns_are_memoized_across_form_maker_instances()
    {
        $first = app(FormMaker::class)->setConnection('testbench')->getTableColumns('wide_records');

        $queries = $this->countQueries(function () use ($first) {
            $second = app(FormMaker::class)->setConnection('testbench')->getTableColumns('wide_records');

            $this->assertSame($first, $second);
        });

        $this->assertSame(0, $queries);
    }

    public function test_cache_is_flushed_when_migrations_end()
    {
        app(FormMaker::class)->setConnection('testbench')->getTableColumns('wide_records');

        event(new MigrationsEnded('up'));

        $queries = $this->countQueries(function () {
            app(FormMaker::class)->setConnection('testbench')->getTableColumns('wide_records');
        });

        $this->assertGreaterThan(0, $queries);
    }

    public function test_flush_can_target_a_single_table()
    {
        $cache = app(TableColumns::class);
        $cache->columns('testbench', 'entries');
        $cache->columns('testbench', 'wide_records');

        $cache->flush('testbench', 'wide_records');

        $this->assertSame(0, $this->countQueries(fn () => $cache->columns('testbench', 'entries')));
        $this->assertGreaterThan(0, $this->countQueries(fn () => $cache->columns('testbench', 'wide_records')));
    }

    public function test_column_types_match_schema_builder()
    {
        $columns = app(FormMaker::class)->setConnection('testbench')->getTableColumns('entries', true);

        foreach ($columns as $column => $value) {
            $this->assertSame(
                Schema::connection('testbench')->getColumnType('entries', $column),
                $value['type']
            );
        }
    }

    public function test_table_prefix_is_applied_once()
    {
        Schema::connection('prefixed')->create('widgets', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->text('notes');
        });

        $columns = app(FormMaker::class)->setConnection('prefixed')->getTableColumns('widgets');

        $this->assertSame(['name', 'notes'], array_keys($columns));
        $this->assertSame('textarea', app(FormMaker::class)->getNormalizedType($columns['notes']['type']));
    }
}
