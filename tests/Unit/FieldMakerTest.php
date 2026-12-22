<?php

namespace Tests\Unit;

use Grafite\Forms\Fields\Checkbox;
use Grafite\Forms\Fields\HasMany;
use Grafite\Forms\Fields\HasOne;
use Grafite\Forms\Fields\Number;
use Grafite\Forms\Fields\Range;
use Grafite\Forms\Fields\Rating;
use Grafite\Forms\Fields\Select;
use Grafite\Forms\Fields\Table;
use Grafite\Forms\Fields\Text;
use Grafite\Forms\Fields\TextArea;
use Grafite\Forms\Services\FieldMaker;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class User extends Model
{
    public $fillable = [
        'name',
        'email',
        'password',
    ];

    public function jobs()
    {
        return $this->hasOne(Job::class);
    }

    public function ideas()
    {
        return $this->belongsToMany(Idea::class);
    }

    public function getNameAttribute()
    {
        return 'joe';
    }

    public function getIdAttribute()
    {
        return 3;
    }
}

class Idea extends Model
{
    public $fillable = [
        'name',
    ];

    public function user()
    {
        return $this->hasOne('User');
    }
}

class Job extends Model
{
    public $fillable = [
        'name',
        'user_id',
    ];

    public function user()
    {
        return $this->hasOne('User');
    }

    public function custom($params)
    {
        return $this->where('name', 'LIKE', "%$params[0]%")->get();
    }
}

class FieldMakerTest extends TestCase
{
    protected $app;

    protected $fieldMaker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = app(User::class);
        $this->fieldMaker = app(FieldMaker::class);
    }

    public function test_make_text()
    {
        $config = Text::make('name')->toArray();
        $field = $this->fieldMaker->make('name', $config);

        $this->assertEquals('<div class="form-group"><label class="control-label" for="Name">Name</label><input class="form-control" id="Name" name="name" type="text" value=""></div>', $field);
    }

    public function test_make_text_with_object()
    {
        $config = Text::make('name')->toArray();
        $field = $this->fieldMaker->make('name', $config, $this->user);

        $this->assertEquals('<div class="form-group"><label class="control-label" for="Name">Name</label><input class="form-control" id="Name" name="name" type="text" value="joe"></div>', $field);
    }

    public function test_create_checkbox_array()
    {
        $object = (object) ['gender[male]' => 'on'];

        $config = Checkbox::make('gender[male]')->toArray();
        $field = $this->fieldMaker->make('gender[male]', $config, $object);

        $this->assertTrue(is_string($field));
        $this->assertEquals('<div class="form-group"><div class="form-check"><input class="form-check-input" id="Gender[male]" type="checkbox" name="gender[male]" checked><label class="form-check-label" for="Gender[male]">Male</label></div></div>', $field);
    }

    public function test_create_multiple_select()
    {
        $object = (object) ['countries' => json_encode(['Canada', 'America'])];
        $config = Select::make('countries', [
            'multiple' => true,
            'options' => [
                'Canada' => 'Canada',
                'America' => 'America',
                'UK' => 'UK',
                'Ireland' => 'Ireland',
            ],
        ])->toArray();
        $field = $this->fieldMaker->make('countries', $config, $object);

        $this->assertTrue(is_string($field));
        $this->assertEquals('<div class="form-group"><label class="control-label" for="Countries">Countries</label><select class="form-select" id="Countries" multiple name="countries[]"><option value="Canada">Canada</option><option value="America">America</option><option value="UK">UK</option><option value="Ireland">Ireland</option></select></div>', $field);
    }

    public function test_create_multiple_nested_string()
    {
        $entry = app(Entry::class)->create([
            'name' => 'test entry',
            'details' => 'this entry is written in',
        ]);

        $config = Number::make('meta[user[id]]', [
            'label' => 'Meta Id',
            'id' => 'MetaId',
        ])->toArray();

        $field = $this->fieldMaker->make('meta[user[id]]', $config, $entry);

        $this->assertTrue(is_string($field));
        $this->assertEquals('<div class="form-group"><label class="control-label" for="MetaId">Meta Id</label><input class="form-control" id="MetaId" name="meta[user[id]]" type="number" value="1"></div>', $field);
    }

    public function test_create_single_nested_string()
    {
        $entry = app(Entry::class)->create([
            'name' => 'test entry',
            'details' => 'this entry is written in',
        ]);

        $config = Text::make('meta[created_at]')->toArray();

        $field = $this->fieldMaker->make('meta[created_at]', $config, $entry);

        $this->assertTrue(is_string($field));
        $this->assertEquals('<div class="form-group"><label class="control-label" for="Meta[created_at]">Created At</label><input class="form-control" id="Meta[created_at]" name="meta[created_at]" type="text" value="1999-01-01"></div>', $field);
    }

    public function test_create_special_string()
    {
        $entry = app(Entry::class)->create([
            'name' => 'test entry',
            'details' => 'this entry is written in [markdown](http://markdown.com)',
        ]);

        $config = TextArea::make('details')->toArray();

        $field = $this->fieldMaker->make('details', $config, $entry);

        $this->assertTrue(is_string($field));
        $this->assertEquals('<div class="form-group"><label class="control-label" for="Details">Details</label><textarea class="form-control" id="Details" rows="5" name="details">this entry is written in [markdown](http://markdown.com)</textarea></div>', $field);
    }

    public function test_create_relationship_without_object()
    {
        $user = app(User::class)->create([
            'name' => 'Joe',
            'email' => 'joe@haltandcatchfire.com',
            'password' => 'password',
        ]);

        $job = app(Job::class)->create([
            'name' => 'Worker',
            'user_id' => 1,
        ]);

        $user->job_id = $job->id;
        $user->save();

        app(Job::class)->create([
            'name' => 'BlackSmith',
        ]);
        app(Job::class)->create([
            'name' => 'Police',
        ]);
        app(Job::class)->create([
            'name' => 'Brogrammer',
        ]);

        $config = HasMany::make('jobs', [
            'model' => Job::class,
            'model_options' => [
                'label' => 'name',
                'value' => 'id',
            ],
        ])->toArray();

        $field = $this->fieldMaker->make('jobs', $config);

        $this->assertTrue(is_string($field));
        $this->assertEquals('<div class="form-group"><label class="control-label" for="Jobs">Jobs</label><select class="form-select" id="Jobs" multiple name="jobs[]"><option value="1">Worker</option><option value="2">BlackSmith</option><option value="3">Police</option><option value="4">Brogrammer</option></select></div>', $field);
    }

    public function test_create_relationship_without_object_with_forced_options()
    {
        $user = app(User::class)->create([
            'name' => 'Joe',
            'email' => 'joe@haltandcatchfire.com',
            'password' => 'password',
        ]);

        $job = app(Job::class)->create([
            'name' => 'Worker',
            'user_id' => 1,
        ]);

        $user->job_id = $job->id;
        $user->save();

        app(Job::class)->create([
            'name' => 'BlackSmith',
        ]);
        app(Job::class)->create([
            'name' => 'Police',
        ]);
        app(Job::class)->create([
            'name' => 'Brogrammer',
        ]);

        $config = HasMany::make('jobs', [
            'model' => Job::class,
            'options' => app(Job::class)->all()->pluck('id', 'name')->toArray(),
        ])->toArray();

        $field = $this->fieldMaker->make('jobs', $config);

        $this->assertTrue(is_string($field));
        $this->assertEquals('<div class="form-group"><label class="control-label" for="Jobs">Jobs</label><select class="form-select" id="Jobs" multiple name="jobs[]"><option value="1">Worker</option><option value="2">BlackSmith</option><option value="3">Police</option><option value="4">Brogrammer</option></select></div>', $field);
    }

    public function test_create_relationship_has_one()
    {
        $user = app(User::class)->create([
            'name' => 'Joe',
            'email' => 'joe@haltandcatchfire.com',
            'password' => 'password',
        ]);

        $job = app(Job::class)->create([
            'name' => 'Worker',
            'user_id' => 1,
        ]);

        $user->job_id = $job->id;
        $user->save();

        app(Job::class)->create([
            'name' => 'BlackSmith',
        ]);
        app(Job::class)->create([
            'name' => 'Police',
        ]);
        app(Job::class)->create([
            'name' => 'Brogrammer',
        ]);

        $config = HasOne::make('jobs', [
            'model' => Job::class,
            'model_options' => [
                'label' => 'name',
                'value' => 'id',
            ],
        ])->toArray();

        $field = $this->fieldMaker->make('jobs', $config, $user);

        $this->assertTrue(is_string($field));
        $this->assertEquals('<div class="form-group"><label class="control-label" for="Jobs">Jobs</label><select class="form-select" id="Jobs" name="jobs"><option value="1">Worker</option><option value="2">BlackSmith</option><option value="3">Police</option><option value="4">Brogrammer</option></select></div>', $field);
    }

    public function test_create_relationship_custom()
    {
        $user = app(User::class)->create([
            'name' => 'Joe',
            'email' => 'joe@haltandcatchfire.com',
            'password' => 'password',
        ]);

        $job = app(Job::class)->create([
            'name' => 'Worker',
            'user_id' => 1,
        ]);

        $user->job_id = $job->id;
        $user->save();

        app(Job::class)->create([
            'name' => 'BlackSmith',
        ]);
        app(Job::class)->create([
            'name' => 'Police',
        ]);
        app(Job::class)->create([
            'name' => 'Brogrammer',
        ]);

        $config = HasOne::make('jobs', [
            'model' => Job::class,
            'model_options' => [
                'method' => 'custom',
                'params' => [
                    'Bro',
                ],
                'label' => 'name',
                'value' => 'id',
            ],
        ])->toArray();

        $field = $this->fieldMaker->make('jobs', $config, $user);

        $this->assertTrue(is_string($field));
        $this->assertEquals('<div class="form-group"><label class="control-label" for="Jobs">Jobs</label><select class="form-select" id="Jobs" name="jobs"><option value="4">Brogrammer</option></select></div>', $field);
    }

    public function test_create_relationship_custom_multiple()
    {
        $user = app(User::class)->create([
            'name' => 'Joe',
            'email' => 'joe@haltandcatchfire.com',
            'password' => 'password',
        ]);

        $idea1 = app(Idea::class)->create([
            'name' => 'Thing',
        ]);
        $idea2 = app(Idea::class)->create([
            'name' => 'Foo',
        ]);

        app(Idea::class)->create([
            'name' => 'Bar',
        ]);
        app(Idea::class)->create([
            'name' => 'Drink',
        ]);

        $user->ideas()->attach([$idea1->id, $idea2->id]);

        $config = HasMany::make('ideas', [
            'model' => Idea::class,
            'model_options' => [
                'label' => 'name',
                'value' => 'id',
            ],
        ])->toArray();

        $field = $this->fieldMaker->make('ideas', $config, $user);

        $this->assertTrue(is_string($field));
        $this->assertEquals('<div class="form-group"><label class="control-label" for="Ideas">Ideas</label><select class="form-select" id="Ideas" multiple name="ideas[]"><option value="1" selected>Thing</option><option value="2" selected>Foo</option><option value="3">Bar</option><option value="4">Drink</option></select></div>', $field);
    }

    public function test_make_table_with_object()
    {
        $config = Table::make('attributes')->toArray();
        $field = $this->fieldMaker->make('attributes', $config, $this->user);

        $this->assertStringContainsString('_formsjs_tableField = function (element) {', $config['assets']['js']);
        $this->assertStringContainsString('_formsjs_getTableRowTemplate = function (element) {', $config['assets']['js']);
        $this->assertStringContainsString('_formsjs_tableAddItem = function (e) {', $config['assets']['js']);
        $this->assertStringContainsString('_formsjs_tableRemoveRow = function (e) {', $config['assets']['js']);
        $this->assertStringContainsString('_formsjs_tableCreateRow = function (element, item, _template, _index, _makeClearRow) {', $config['assets']['js']);
        $this->assertStringContainsString('data-formsjs-onload="_formsjs_tableField"', $field);
        $this->assertStringContainsString('data-formsjs-onload-data="{&quot;columns&quot;:2}"', $field);
    }

    public function test_make_rating()
    {
        $config = Rating::make('skills')->toArray();
        $field = $this->fieldMaker->make('skills', $config);

        $this->assertStringContainsString('_formsjs_rating_field = function (element) {', $config['assets']['js']);
        $this->assertStringContainsString('data-formsjs-onload-data="fontawesome-stars-o"', $field);
    }

    public function test_make_range()
    {
        $config = Range::make('skills')->toArray();
        $field = $this->fieldMaker->make('skills', $config);

        $this->assertStringContainsString('<input class="form-range" id="Skills" name="skills" type="range" value="">', $field);
    }

    public function test_input_group_without_errors_is_unchanged()
    {
        $config = Text::make('name')->after('<button>Go</button>')->toArray();
        $field = $this->fieldMaker->make('name', $config);

        $this->assertEquals('<div class="form-group"><label class="control-label" for="Name">Name</label><div class="input-group"><input class="form-control" id="Name" name="name" type="text" value=""><button>Go</button></div></div>', $field);
    }

    public function test_input_group_renders_its_errors_inside_the_group()
    {
        $this->withNameError();

        $config = Text::make('name')
            ->before('<span class="input-group-text">@</span>')
            ->after('<button>Go</button>')
            ->toArray();
        $field = $this->fieldMaker->make('name', $config);

        $this->assertMatchesRegularExpression('/<div class="input-group has-validation"><span class="input-group-text">@<\/span><input class="\s*form-control is-invalid"/', $field);
        $this->assertStringContainsString('<button>Go</button><div class="invalid-feedback">The name field is required.</div></div></div>', $field);
        $this->assertSame(1, substr_count($field, 'The name field is required.'));
    }

    public function test_input_group_errors_stay_inside_the_group_when_horizontal()
    {
        $this->withNameError();
        $this->fieldMaker->orientation = 'horizontal';

        $config = Text::make('name')->after('<button>Go</button>')->toArray();
        $field = $this->fieldMaker->make('name', $config);

        $this->assertStringContainsString('<div class="col-md-10"><div class="input-group has-validation"><input', $field);
        $this->assertStringContainsString('<button>Go</button><div class="invalid-feedback">The name field is required.</div></div></div>', $field);
        $this->assertSame(1, substr_count($field, 'The name field is required.'));
    }

    public function test_errors_without_an_input_group_follow_the_field()
    {
        $this->withNameError();

        $config = Text::make('name')->toArray();
        $field = $this->fieldMaker->make('name', $config);

        $this->assertStringNotContainsString('has-validation', $field);
        $this->assertStringContainsString('name="name" type="text" value=""><div class="invalid-feedback">The name field is required.</div></div>', $field);
    }

    public function test_input_group_validation_class_is_configurable()
    {
        $this->withNameError();
        config(['forms.form.before-after-input-validation-class' => '']);

        $config = Text::make('name')->after('<button>Go</button>')->toArray();
        $field = app(FieldMaker::class)->make('name', $config);

        $this->assertStringContainsString('<div class="input-group"><input', $field);
    }

    protected function withNameError()
    {
        session()->start();
        session()->put('errors', (new ViewErrorBag)->put('default', new MessageBag([
            'name' => ['The name field is required.'],
        ])));
    }
}
