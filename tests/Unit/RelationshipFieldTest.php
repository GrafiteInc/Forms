<?php

namespace Tests\Unit;

use Grafite\Forms\Builders\FieldBuilder;
use Grafite\Forms\Fields\AsyncHasMany;
use Grafite\Forms\Fields\AsyncHasOne;
use Grafite\Forms\Fields\Bootstrap\AsyncHasMany as BootstrapAsyncHasMany;
use Grafite\Forms\Fields\HasMany;
use Grafite\Forms\Fields\HasOne;
use Grafite\Forms\Services\FieldMaker;
use Grafite\Forms\Services\RelationshipSearch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use Tests\TestCase;

class RelationshipFieldJob extends Model
{
    protected $table = 'jobs';

    public $fillable = ['name', 'user_id'];

    public function scopeNamed($query, $params)
    {
        return $query->where('name', 'like', $params[0].'%');
    }
}

class RelationshipFieldJobWithAccessor extends Model
{
    protected $table = 'jobs';

    public function getDisplayNameAttribute()
    {
        return 'Role: '.$this->name;
    }
}

class RelationshipFieldIdea extends Model
{
    protected $table = 'ideas';

    public $fillable = ['name'];
}

class RelationshipFieldUser extends Model
{
    protected $table = 'users';

    public $fillable = ['name', 'email', 'password', 'job_id'];

    public function ideas()
    {
        return $this->belongsToMany(RelationshipFieldIdea::class, 'idea_user', 'user_id', 'idea_id');
    }
}

class RelationshipFieldTest extends TestCase
{
    protected $fieldMaker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fieldMaker = app(FieldMaker::class);
    }

    protected function seedRows($table, $count)
    {
        $rows = [];

        for ($i = 1; $i <= $count; $i++) {
            $rows[] = ['name' => ucfirst(rtrim($table, 's')).' '.$i];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    protected function makeUser($attributes = [])
    {
        return RelationshipFieldUser::create(array_merge([
            'name' => 'Joe',
            'email' => 'joe@example.com',
            'password' => 'password',
        ], $attributes));
    }

    protected function queriesOn($table)
    {
        return array_values(array_filter(
            array_column(DB::getQueryLog(), 'query'),
            fn ($query) => str_contains($query, 'from "'.$table.'"')
        ));
    }

    public function test_default_query_is_bounded_and_selects_only_the_needed_columns()
    {
        $this->seedRows('jobs', 1200);
        Log::spy();
        DB::enableQueryLog();

        $config = HasOne::make('job_id', ['model' => RelationshipFieldJob::class])->toArray();
        $field = $this->fieldMaker->make('job_id', $config);

        $this->assertSame(['select "jobs"."id", "jobs"."name" from "jobs" limit 501'], $this->queriesOn('jobs'));
        $this->assertSame(501, substr_count($field, '<option'));
        $this->assertStringContainsString('<option value="500">Job 500</option>', $field);
        $this->assertStringNotContainsString('Job 501<', $field);
        $this->assertStringContainsString('<option value="" disabled>Showing first 500 results</option></select>', $field);

        Log::shouldHaveReceived('warning')->once();
    }

    public function test_truncation_warning_is_logged_once_per_field()
    {
        $this->seedRows('jobs', 20);
        Log::spy();

        $builder = app(FieldBuilder::class);
        $options = [
            'model' => RelationshipFieldJob::class,
            'model_options' => ['limit' => 5],
            'attributes' => ['id' => 'Job'],
        ];

        $builder->makeRelationship('job_id', null, $options);
        $builder->makeRelationship('job_id', null, $options);

        Log::shouldHaveReceived('warning')->once();
    }

    public function test_a_small_relationship_has_no_notice_or_warning()
    {
        $this->seedRows('jobs', 3);
        Log::spy();

        $config = HasOne::make('job_id', ['model' => RelationshipFieldJob::class])->toArray();
        $field = $this->fieldMaker->make('job_id', $config);

        $this->assertSame(3, substr_count($field, '<option'));
        $this->assertStringNotContainsString('disabled', $field);

        Log::shouldNotHaveReceived('warning');
    }

    public function test_selected_record_beyond_the_limit_is_still_rendered_for_has_one()
    {
        $this->seedRows('jobs', 1200);
        $user = $this->makeUser(['job_id' => 1100]);
        DB::enableQueryLog();

        $config = HasOne::make('job_id', ['model' => RelationshipFieldJob::class])->toArray();
        $field = $this->fieldMaker->make('job_id', $config, $user);

        $this->assertStringContainsString('<option value="1100" selected>Job 1100</option>', $field);
        $this->assertSame(502, substr_count($field, '<option'));

        $queries = $this->queriesOn('jobs');
        $this->assertCount(2, $queries);
        $this->assertSame('select "jobs"."id", "jobs"."name" from "jobs" where "jobs"."id" in (?) limit 2', $queries[1]);
    }

    public function test_selected_records_beyond_the_limit_are_still_rendered_for_has_many()
    {
        $this->seedRows('ideas', 600);
        $user = $this->makeUser();
        $user->ideas()->attach([3, 550]);

        $config = HasMany::make('ideas', ['model' => RelationshipFieldIdea::class])->toArray();
        $field = $this->fieldMaker->make('ideas', $config, $user->fresh());

        $this->assertStringContainsString('<option value="3" selected>Idea 3</option>', $field);
        $this->assertStringContainsString('<option value="550" selected>Idea 550</option>', $field);
        $this->assertStringNotContainsString('<option value="549"', $field);
        $this->assertSame(502, substr_count($field, '<option'));
    }

    public function test_the_limit_can_be_set_per_field()
    {
        $this->seedRows('jobs', 20);

        $config = HasOne::make('job_id', ['model' => RelationshipFieldJob::class])->modelLimit(10)->toArray();
        $field = $this->fieldMaker->make('job_id', $config);

        $this->assertSame(11, substr_count($field, '<option'));
        $this->assertStringContainsString('Showing first 10 results', $field);
    }

    public function test_the_limit_and_notice_can_be_set_in_config()
    {
        $this->seedRows('jobs', 20);
        config([
            'forms.relationships.limit' => 5,
            'forms.relationships.truncated_label' => 'Only :limit shown',
        ]);

        $config = HasOne::make('job_id', ['model' => RelationshipFieldJob::class])->toArray();
        $field = $this->fieldMaker->make('job_id', $config);

        $this->assertSame(6, substr_count($field, '<option'));
        $this->assertStringContainsString('<option value="" disabled>Only 5 shown</option>', $field);
    }

    public function test_an_accessor_label_selects_whole_rows()
    {
        $this->seedRows('jobs', 3);
        DB::enableQueryLog();

        $config = HasOne::make('job_id', [
            'model' => RelationshipFieldJobWithAccessor::class,
            'model_options' => ['label' => 'display_name'],
        ])->toArray();
        $field = $this->fieldMaker->make('job_id', $config);

        $this->assertSame(['select * from "jobs" limit 501'], $this->queriesOn('jobs'));
        $this->assertStringContainsString('<option value="2">Role: Job 2</option>', $field);
    }

    public function test_a_scope_method_is_bounded()
    {
        $this->seedRows('jobs', 30);
        DB::enableQueryLog();

        $config = HasOne::make('job_id', ['model' => RelationshipFieldJob::class])
            ->modelMethod('named')
            ->modelParams(['Job 1'])
            ->modelLimit(5)
            ->toArray();
        $field = $this->fieldMaker->make('job_id', $config);

        $this->assertSame(
            ['select "jobs"."id", "jobs"."name" from "jobs" where "name" like ? limit 6'],
            $this->queriesOn('jobs')
        );
        $this->assertStringContainsString('<option value="1">Job 1</option>', $field);
        $this->assertStringContainsString('Showing first 5 results', $field);
    }

    public function test_explicit_all_method_is_deprecated_but_still_supported()
    {
        $this->seedRows('jobs', 3);
        DB::enableQueryLog();

        $deprecations = [];
        set_error_handler(function ($errno, $message) use (&$deprecations) {
            $deprecations[] = $message;

            return true;
        }, E_USER_DEPRECATED);

        try {
            $config = HasOne::make('job_id', ['model' => RelationshipFieldJob::class])->modelMethod('all')->toArray();
            $field = $this->fieldMaker->make('job_id', $config);
        } finally {
            restore_error_handler();
        }

        $this->assertCount(1, $deprecations);
        $this->assertStringContainsString('"all" is deprecated', $deprecations[0]);
        $this->assertSame(['select * from "jobs"'], $this->queriesOn('jobs'));
        $this->assertStringContainsString('<option value="1">Job 1</option><option value="2">Job 2</option><option value="3">Job 3</option>', $field);
    }

    public function test_supplied_options_skip_the_model_query()
    {
        $this->seedRows('jobs', 3);
        DB::enableQueryLog();

        $config = HasOne::make('job_id', [
            'model' => RelationshipFieldJob::class,
            'options' => ['Custom' => 9],
        ])->toArray();
        $field = $this->fieldMaker->make('job_id', $config);

        $this->assertSame([], $this->queriesOn('jobs'));
        $this->assertStringContainsString('<option value="9">Custom</option>', $field);
    }

    public function test_async_has_many_renders_only_selected_records()
    {
        Route::get('relationship-search', fn () => [])->name('relationship.search');

        $this->seedRows('ideas', 50);
        $user = $this->makeUser();
        $user->ideas()->attach([7, 42]);
        DB::enableQueryLog();

        $config = AsyncHasMany::make('ideas', [
            'model' => RelationshipFieldIdea::class,
            'route' => 'relationship.search',
        ])->toArray();
        $field = $this->fieldMaker->make('ideas', $config, $user->fresh());

        $this->assertStringContainsString('<option value="7" selected>Idea 7</option><option value="42" selected>Idea 42</option></select>', $field);
        $this->assertSame(2, substr_count($field, '<option'));

        // Apart from loading the user's own relation, the only ideas query is the selected lookup.
        $lookups = array_values(array_filter($this->queriesOn('ideas'), fn ($query) => ! str_contains($query, 'idea_user')));
        $this->assertSame(['select "ideas"."id", "ideas"."name" from "ideas" where "ideas"."id" in (?, ?) limit 3'], $lookups);

        $data = json_decode($config['attributes']['data-formsjs-onload-data'], true);
        $this->assertStringEndsWith('/relationship-search', $data['url']);
        $this->assertSame(2, $data['minChars']);
        $this->assertSame('q', $data['searchParam']);
        $this->assertSame('_formsjs_asyncRelationshipField', $config['attributes']['data-formsjs-onload']);
        $this->assertArrayNotHasKey('route', $config['attributes']);
        $this->assertArrayNotHasKey('async', $config['attributes']);
        $this->assertStringContainsString(' multiple ', $field);
    }

    public function test_async_has_one_with_nothing_selected_renders_no_options()
    {
        $this->seedRows('jobs', 50);
        DB::enableQueryLog();

        $config = AsyncHasOne::make('job_id', [
            'model' => RelationshipFieldJob::class,
            'url' => '/jobs/search',
            'min_chars' => 3,
        ])->toArray();
        $field = $this->fieldMaker->make('job_id', $config);

        $this->assertSame([], $this->queriesOn('jobs'));
        $this->assertSame(0, substr_count($field, '<option'));
        $this->assertSame(3, json_decode($config['attributes']['data-formsjs-onload-data'], true)['minChars']);
    }

    public function test_bootstrap_async_has_many_uses_tom_select_loader()
    {
        $config = BootstrapAsyncHasMany::make('ideas', [
            'model' => RelationshipFieldIdea::class,
            'url' => '/ideas/search',
        ])->toArray();

        $this->assertSame('_formsjs_bootstrapAsyncRelationshipField', $config['attributes']['data-formsjs-onload']);
        $this->assertStringContainsString('load: function (query, callback)', $config['assets']['js']);
        $this->assertTrue($config['attributes']['multiple']);
    }

    public function test_async_field_without_an_endpoint_throws()
    {
        $this->expectException(InvalidArgumentException::class);

        AsyncHasOne::make('job_id', ['model' => RelationshipFieldJob::class])->toArray();
    }

    public function test_relationship_search_respond_returns_value_label_pairs()
    {
        foreach (['Beta', 'Alpha', 'Alphabet', 'Gamma'] as $name) {
            RelationshipFieldJob::create(['name' => $name]);
        }

        $results = RelationshipSearch::respond(RelationshipFieldJob::query(), 'alph');

        $this->assertSame([
            ['value' => 2, 'label' => 'Alpha'],
            ['value' => 3, 'label' => 'Alphabet'],
        ], $results);

        $this->assertCount(2, RelationshipSearch::respond(RelationshipFieldJob::query(), '', 'name', 'id', 2));
    }

    public function test_relationship_search_respond_treats_wildcards_literally()
    {
        foreach (['100% Cotton', '100 Cotton', 'a_b', 'axb', 'bang!'] as $name) {
            RelationshipFieldJob::create(['name' => $name]);
        }

        $labels = fn ($term) => array_column(RelationshipSearch::respond(RelationshipFieldJob::query(), $term), 'label');

        $this->assertSame(['100% Cotton'], $labels('100%'));
        $this->assertSame(['a_b'], $labels('a_b'));
        $this->assertSame(['bang!'], $labels('g!'));
    }

    public function test_relationship_search_respond_works_on_a_relation()
    {
        $this->seedRows('ideas', 10);
        $user = $this->makeUser();
        $user->ideas()->attach([2, 10]);

        $results = RelationshipSearch::respond($user->ideas(), 'Idea');

        // Ordered by label: "Idea 10" sorts before "Idea 2".
        $this->assertSame([10, 2], array_column($results, 'value'));
    }
}
