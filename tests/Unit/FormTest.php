<?php

namespace Tests\Unit;

use Grafite\Forms\Forms\Form;
use Grafite\Forms\Services\FormAssets;
use Illuminate\Support\Facades\Route;
use ReflectionProperty;
use Tests\TestCase;

class FormTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->session([
            'token' => 'tester',
        ]);

        Route::post('foo')->name('going.somewhere');

        $this->setBundledJavaScriptCache([]);

        $this->form = app(Form::class);
    }

    public function test_open()
    {
        $form = $this->form->open([
            'url' => [
                'somewhere/special',
            ],
            'files' => true,
        ]);

        $this->assertStringContainsString('http://localhost/somewhere/special', $form);
        $this->assertStringContainsString('method="POST"', $form);
        $this->assertStringContainsString('enctype="multipart/form-data"', $form);
    }

    public function test_close()
    {
        $form = $this->form->close();

        $this->assertStringContainsString('</form>', $form);
    }

    public function test_token()
    {
        $form = $this->form->token();

        $this->assertStringContainsString('name="_token"', $form);
    }

    public function test_confirm()
    {
        $form = $this->form->confirm('Are you sure?');

        $this->assertStringContainsString('Are you sure?', $form->confirmMessage);
    }

    public function test_action()
    {
        $form = $this->form->action('post', 'going.somewhere');

        $this->assertStringContainsString('_token', (string) $form);
        $this->assertStringContainsString('localhost/foo', (string) $form);
        $this->assertStringContainsString('POST', (string) $form);
        $this->assertStringContainsString('btn btn-primary', (string) $form);
    }

    public function test_action_with_confirm()
    {
        $form = $this->form->confirm('Are you sure?')->action('post', 'going.somewhere');

        $this->assertStringContainsString('_token', (string) $form);
        $this->assertStringContainsString('localhost/foo', (string) $form);
        $this->assertStringContainsString('POST', (string) $form);
        $this->assertStringContainsString('btn btn-primary', (string) $form);
        $this->assertStringContainsString('Are you sure?', (string) $form);
    }

    public function test_multiple_action_calls_load_default_js_once()
    {
        $this->setBundledJavaScriptCache([]);

        foreach (range(1, 3) as $i) {
            app(Form::class)->action('post', 'going.somewhere');
        }

        $this->assertSame(['default.js'], array_keys($this->getBundledJavaScriptCache()));

        // Replace the cached source: if action() reread the file from disk
        // the sentinel would not appear in the registered JavaScript.
        $this->setBundledJavaScriptCache(['default.js' => '/* cached:_ajaxMethod */']);

        $form = app(Form::class)->action('post', 'going.somewhere');

        $this->assertSame('/* cached:ajax */', last($form->assets->js));
    }

    public function test_action_applies_configured_ajax_method_after_cache()
    {
        app(Form::class)->action('post', 'going.somewhere');

        config(['forms.global-ajax-method' => 'customAjax']);

        $form = app(Form::class)->action('post', 'going.somewhere');
        $js = last($form->assets->js);

        $this->assertStringContainsString('customAjax', $js);
        $this->assertStringNotContainsString('_ajaxMethod', $js);
    }

    protected function getBundledJavaScriptCache()
    {
        return (new ReflectionProperty(FormAssets::class, 'bundledJavaScript'))->getValue(null);
    }

    protected function setBundledJavaScriptCache(array $value)
    {
        (new ReflectionProperty(FormAssets::class, 'bundledJavaScript'))->setValue(null, $value);
    }
}
