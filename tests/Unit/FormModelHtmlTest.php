<?php

namespace Tests\Unit;

use Grafite\Forms\Fields\Email;
use Grafite\Forms\Fields\Name;
use Grafite\Forms\Forms\ModelForm;
use Grafite\Forms\Traits\HasForm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Tests\TestCase;

class CarForm extends ModelForm
{
    public $model = Car::class;

    public $routePrefix = 'cars';

    public $modalTitle = 'Car Thingy';

    public $triggerContent = 'Design a new Car!';

    public $triggerClass = 'btn btn-obtuse';

    public function fields()
    {
        return [
            Name::make('name', [
                'visible' => true,
                'sortable' => true,
            ]),
            Email::make('email'),
        ];
    }
}

class Car extends Model
{
    use HasForm;

    public $form = CarForm::class;
}

class UserFormWithHtml extends ModelForm
{
    public $model = User::class;

    public $routePrefix = 'users';

    public $paginate = 1;

    public $formId = 'userForm';

    public $confirmMessage = 'Are you sure you want to delete this?';

    public $buttons = [
        'submit' => 'Save',
    ];

    public $buttonClasses = [
        'delete' => 'deleter-button',
        'submit' => 'submit-button',
    ];

    public $formClass = 'formy-informer';

    public $formDeleteClass = 'formy-deleter';

    public function fields()
    {
        return [
            Name::make('name', [
                'visible' => true,
                'sortable' => true,
            ]),
            Email::make('email'),
        ];
    }
}

class UserIndexEscapeForm extends ModelForm
{
    public $model = User::class;

    public $routePrefix = 'users';

    public function fields()
    {
        return [
            Name::make('name')->visible()->sortable(),
            Email::make('email')->visible()->template('<strong>{value}</strong>'),
        ];
    }
}

/**
 * A user whose badge accessor returns an HtmlString: the way to put raw
 * HTML in an index cell on purpose.
 */
class UserWithBadge extends User
{
    protected $table = 'users';

    public function getBadgeAttribute()
    {
        return new HtmlString('<span class="badge">ok</span>');
    }
}

class UserWithBadgeIndexForm extends ModelForm
{
    public $model = UserWithBadge::class;

    public $routePrefix = 'users';

    public function fields()
    {
        return [
            Name::make('name')->visible(),
        ];
    }

    public function indexColumns()
    {
        return [
            'name' => [
                'label' => 'Name',
                'sortable' => false,
                'table_class' => null,
                'template' => null,
            ],
            'badge' => [
                'label' => 'Badge',
                'sortable' => false,
                'table_class' => null,
                'template' => null,
            ],
        ];
    }
}

class FormModelHtmlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->session([
            'token' => 'tester',
        ]);

        Route::post('users')->name('users.store');
        Route::post('users/search')->name('users.search');
        Route::get('users')->name('users.index');
        Route::get('users/{id}')->name('users.edit');
        Route::put('users/{id}')->name('users.update');
        Route::delete('users/{id}')->name('users.destroy');

        Route::post('cars')->name('cars.store');
        Route::post('cars/search')->name('cars.search');
        Route::get('cars')->name('cars.index');
        Route::get('cars/{id}')->name('cars.edit');
        Route::put('cars/{id}')->name('cars.update');
        Route::delete('cars/{id}')->name('cars.destroy');

        $user = new User;
        $user->name = 'Batman';
        $user->email = 'bruce@wayne.com';
        $user->password = bcrypt('password');
        $user->save();

        $user = new User;
        $user->name = 'Superman';
        $user->email = 'clark@dailybugle.com';
        $user->password = bcrypt('password');
        $user->save();

        $this->form = app(UserFormWithHtml::class);
    }

    public function test_car_form()
    {
        $form = (new Car)->form()->create();

        $this->assertStringContainsString('<label class="control-label" for="Name">Name</label>', $form);
    }

    public function test_car_form_has_id()
    {
        $form = (new Car)->form()->create();

        $this->assertStringContainsString($form->getFormId(), $form->render());
        $this->assertNotNull($form->getFormId());
    }

    public function test_car_form_as_modal()
    {
        $form = (new Car)->form()->create()->asModal();

        $this->assertStringContainsString('<h5 class="modal-title">Car Thingy</h5>', $form);
        $this->assertStringContainsString('btn btn-obtuse', $form);
        $this->assertStringContainsString('Design a new Car!', $form);
        $this->assertStringContainsString('data-toggle', $form);
        $this->assertStringContainsString('data-target', $form);
        $this->assertStringContainsString('data-bs-target', $form);
        $this->assertStringContainsString('data-bs-toggle', $form);
    }

    public function test_car_form_as_modal_with_custom_options()
    {
        $form = (new Car)->form()->create()->asModal('make new button now', 'btn w-100', 'this model of car is the best', 'New Car Builder Tool');

        $this->assertStringContainsString('<h5 class="modal-title">New Car Builder Tool</h5>', $form);
        $this->assertStringContainsString('btn w-100', $form);
        $this->assertStringContainsString('this model of car is the best', $form);
        $this->assertStringContainsString('make new button now', $form);
        $this->assertStringContainsString('data-toggle', $form);
        $this->assertStringContainsString('data-target', $form);
        $this->assertStringContainsString('data-bs-target', $form);
        $this->assertStringContainsString('data-bs-toggle', $form);
    }

    public function test_index()
    {
        $form = $this->form->index();

        $this->assertStringContainsString('http://localhost?sort_by=name&amp;order=desc', $form);
        $this->assertStringContainsString('<th>Email</th>', $form);
        $this->assertStringContainsString('Batman', $form);
        $this->assertStringContainsString('confirm', $form);
        $this->assertStringContainsString('Are you sure you want to delete', $form);
        $this->assertStringContainsString('<a class="btn btn-outline-primary" href="http://localhost/users/1">Edit</a>', $form);
        $this->assertStringContainsString('http://localhost?page=2', $form);
    }

    public function test_index_to_json()
    {
        $form = $this->form->index()->toJson();

        $this->assertStringContainsString('current_page', $form);
        $this->assertStringContainsString('"email":"bruce@wayne.com"', $form);
        $this->assertStringContainsString('Batman', $form);
        $this->assertStringContainsString('page=2', $form);
    }

    public function test_index_search_form()
    {
        $form = $this->form->index()->search('users.search', 'Search Me', 'Search Waht?', 'get');

        $this->assertStringContainsString('GET', $form);
        $this->assertStringContainsString('Search Me', $form);
        $this->assertStringContainsString('Search Waht?', $form);
        $this->assertStringContainsString('users/search', $form);
        $this->assertStringContainsString('input', $form);
        $this->assertStringContainsString('button', $form);
    }

    protected function makeUser($name, $email = null)
    {
        $user = new User;
        $user->name = $name;
        $user->email = $email ?? uniqid().'@example.com';
        $user->password = 'password';
        $user->save();

        return $user;
    }

    public function test_index_escapes_script_and_event_handler_markup()
    {
        $this->makeUser('<script>alert(1)</script>');
        $this->makeUser('<img src=x onerror=alert(1)>');

        $html = (string) app(UserIndexEscapeForm::class)->index();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $html);
        $this->assertStringContainsString('<td>&lt;script&gt;alert(1)&lt;/script&gt;</td>', $html);
        $this->assertStringContainsString('<td>&lt;img src=x onerror=alert(1)&gt;</td>', $html);
    }

    public function test_index_escapes_quotes()
    {
        $this->makeUser('O\'Brien "Hammer"');

        $html = (string) app(UserIndexEscapeForm::class)->index();

        $this->assertStringContainsString('<td>O&#039;Brien &quot;Hammer&quot;</td>', $html);
        $this->assertStringNotContainsString('O\'Brien "Hammer"', $html);
    }

    public function test_index_template_markup_is_kept_but_value_escaped()
    {
        $this->makeUser('Robin', '"><script>x</script>');

        $html = (string) app(UserIndexEscapeForm::class)->index();

        $this->assertStringContainsString('<strong>&quot;&gt;&lt;script&gt;x&lt;/script&gt;</strong>', $html);
        $this->assertStringContainsString('<strong>bruce@wayne.com</strong>', $html);
        $this->assertStringNotContainsString('<script>x</script>', $html);
    }

    public function test_index_renders_htmlable_values_raw()
    {
        $html = (string) app(UserWithBadgeIndexForm::class)->index();

        $this->assertStringContainsString('<td><span class="badge">ok</span></td>', $html);
        $this->assertStringContainsString('<td>Batman</td>', $html);
    }

    public function test_index_through_component_is_escaped()
    {
        $this->makeUser('<img src=x onerror=alert(1)>');

        $html = Blade::render('<x-f-model :form="$form" action="index" />', [
            'form' => UserIndexEscapeForm::class,
        ]);

        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
    }
}
