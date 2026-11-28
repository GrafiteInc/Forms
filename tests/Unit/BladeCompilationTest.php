<?php

namespace Tests\Unit;

use Grafite\Forms\Fields\Email;
use Grafite\Forms\Fields\Name;
use Grafite\Forms\Fields\Text;
use Grafite\Forms\Forms\BaseForm;
use Grafite\Forms\Forms\ModelForm;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Illuminate\View\Component;
use Tests\TestCase;

class BladeSafeUserForm extends ModelForm
{
    public $model = User::class;

    public $routePrefix = 'users';

    public function fields()
    {
        return [
            Name::make('name'),
            Email::make('email'),
        ];
    }
}

class BladeSafeBaseForm extends BaseForm
{
    public $route = 'users.store';

    public function fields()
    {
        return [
            Text::make('nickname', [
                'value' => BladeCompilationTest::PAYLOAD,
            ]),
        ];
    }
}

/**
 * The usual way to use a form in an app: a component that returns render().
 */
class BladeSafeUserComponent extends Component
{
    public function __construct(public $user) {}

    public function render()
    {
        return app(BladeSafeUserForm::class)->edit($this->user)->render();
    }
}

/**
 * A Blade component whose render() returns a string has that string compiled
 * as a Blade template, so a saved value of {{ 7 * 191 }} would render as 1337.
 */
class BladeCompilationTest extends TestCase
{
    public const PAYLOAD = '{{ 7 * 191 }}';

    protected $user;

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

        $this->user = new User;
        $this->user->name = self::PAYLOAD;
        $this->user->email = 'bruce@wayne.com';
        $this->user->password = bcrypt('password');
        $this->user->save();
    }

    public function test_render_returns_an_html_string()
    {
        $form = app(BladeSafeUserForm::class)->edit($this->user);

        $this->assertInstanceOf(HtmlString::class, $form->render());
        $this->assertSame((string) $form, $form->render()->toHtml());
    }

    public function test_as_modal_returns_an_html_string()
    {
        $modal = app(BladeSafeUserForm::class)->create()->asModal();

        $this->assertInstanceOf(HtmlString::class, $modal);
        $this->assertStringContainsString('modal-dialog', $modal->toHtml());
    }

    public function test_render_when_returns_an_html_string()
    {
        $form = app(BladeSafeUserForm::class)->edit($this->user);

        $this->assertInstanceOf(HtmlString::class, $form->renderWhen(true));
        $this->assertSame((string) $form, $form->renderWhen(fn () => true)->toHtml());
        $this->assertSame('', $form->renderWhen(false)->toHtml());
        $this->assertSame('', $form->renderWhen(fn () => false)->toHtml());
    }

    public function test_modal_forms_still_render_as_strings()
    {
        $form = app(BladeSafeUserForm::class)->create();
        $form->deleteAsModal = true;

        $html = (string) $form->delete($this->user);

        $this->assertStringContainsString('modal-dialog', $html);
    }

    public function test_component_returning_render_does_not_compile_field_values()
    {
        Blade::component('blade-safe-user', BladeSafeUserComponent::class);

        $html = Blade::render('<x-blade-safe-user :user="$user" />', ['user' => $this->user]);

        $this->assertPayloadNotCompiled($html);
    }

    public function test_render_for_livewire_returns_a_view_that_does_not_compile_field_values()
    {
        $view = app(BladeSafeUserForm::class)->edit($this->user)->renderForLivewire();

        $this->assertInstanceOf(View::class, $view);

        $html = $view->render();

        $this->assertStringStartsWith('<div wire:ignore>', $html);
        $this->assertPayloadNotCompiled($html);
    }

    public function test_f_component_does_not_compile_content()
    {
        $html = Blade::render('<x-f :content="$content" />', ['content' => self::PAYLOAD]);

        $this->assertSame(self::PAYLOAD, trim($html));
    }

    public function test_f_base_component_does_not_compile_field_values()
    {
        $html = Blade::render('<x-f-base :form="$form" />', ['form' => BladeSafeBaseForm::class]);

        $this->assertPayloadNotCompiled($html);
    }

    public function test_f_model_component_does_not_compile_field_values()
    {
        $html = Blade::render('<x-f-model :form="$form" action="edit" :model="$user" />', [
            'form' => BladeSafeUserForm::class,
            'user' => $this->user,
        ]);

        $this->assertPayloadNotCompiled($html);
    }

    public function test_f_model_component_as_modal_does_not_compile_field_values()
    {
        $html = Blade::render('<x-f-model :form="$form" action="edit" :model="$user" :modal="true" />', [
            'form' => BladeSafeUserForm::class,
            'user' => $this->user,
        ]);

        $this->assertStringContainsString('modal-dialog', $html);
        $this->assertPayloadNotCompiled($html);
    }

    public function test_f_action_component_does_not_compile_payload_values()
    {
        $html = Blade::render('<x-f-action route="users.store" :payload="$payload" />', [
            'payload' => ['nickname' => self::PAYLOAD],
        ]);

        $this->assertPayloadNotCompiled($html);
    }

    public function test_f_modal_component_does_not_compile_payload_values()
    {
        $html = Blade::render('<x-f-modal route="users.store" :payload="$payload" />', [
            'payload' => ['nickname' => self::PAYLOAD],
        ]);

        $this->assertStringContainsString('modal-dialog', $html);
        $this->assertPayloadNotCompiled($html);
    }

    public function test_f_delete_component_does_not_compile_its_message()
    {
        $html = Blade::render('<x-f-delete :form="$form" :item="$user" :confirm="true" :confirm-message="$message" />', [
            'form' => BladeSafeUserForm::class,
            'user' => $this->user,
            'message' => self::PAYLOAD,
        ]);

        $this->assertPayloadNotCompiled($html);
    }

    public function test_f_search_component_does_not_compile_its_placeholder()
    {
        $html = Blade::render('<x-f-search :index="$form" route="users.search" :placeholder="$placeholder" />', [
            'form' => app(BladeSafeUserForm::class),
            'placeholder' => self::PAYLOAD,
        ]);

        $this->assertPayloadNotCompiled($html);
    }

    protected function assertPayloadNotCompiled(string $html): void
    {
        $this->assertStringContainsString(self::PAYLOAD, $html);
        $this->assertStringNotContainsString('1337', $html);
    }
}
