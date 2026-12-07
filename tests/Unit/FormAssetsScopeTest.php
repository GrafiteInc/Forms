<?php

namespace Tests\Unit;

use Grafite\Forms\Fields\Select;
use Grafite\Forms\Services\FormAssets;
use ReflectionProperty;
use Tests\TestCase;

/**
 * FormAssets collects per-request assets, so under Octane (or any
 * long-running worker) it must not carry state from one request into the
 * next. Octane resets scoped bindings between requests with
 * forgetScopedInstances(), which these tests use to simulate a new request.
 */
class FormAssetsScopeTest extends TestCase
{
    protected function simulateNextRequest()
    {
        $this->app->forgetScopedInstances();
    }

    protected function minifyCache(FormAssets $assets)
    {
        return (new ReflectionProperty(FormAssets::class, 'minifyCache'))->getValue($assets);
    }

    public function test_same_instance_is_shared_within_a_request()
    {
        $this->assertSame(app(FormAssets::class), app(FormAssets::class));
    }

    public function test_assets_do_not_leak_into_the_next_request()
    {
        $first = app(FormAssets::class)
            ->addStylesheets(['https://cdn.test/scope-one.css'])
            ->addScripts(['https://cdn.test/scope-one.js'])
            ->addStyles('.scope-one { color: red; }')
            ->addJs('/* scope-one-js */');

        $this->assertStringContainsString('scope-one', $first->render());

        $this->simulateNextRequest();

        $second = app(FormAssets::class);

        $this->assertNotSame($first, $second);
        $this->assertStringNotContainsString('scope-one', $second->render());
    }

    public function test_generated_field_scripts_do_not_leak_into_the_next_request()
    {
        (string) Select::make('field')->selectOptions(['A' => 1])->hiddenUnless('Previous_Field', 'visible');

        $this->assertStringContainsString('_visual_validation_Previous_Field', app(FormAssets::class)->render());

        $this->simulateNextRequest();

        $this->assertStringNotContainsString('_visual_validation_Previous_Field', app(FormAssets::class)->render());
    }

    public function test_minify_cache_is_instance_state()
    {
        $this->assertFalse((new ReflectionProperty(FormAssets::class, 'minifyCache'))->isStatic());
    }

    public function test_minify_cache_is_reused_within_a_request_and_dropped_after_it()
    {
        $this->app['env'] = 'production';

        $first = app(FormAssets::class)->addJs('console.log("scope-one");');

        $this->assertSame($first->render('scripts'), $first->render('scripts'));
        $this->assertCount(1, $this->minifyCache($first));

        $this->simulateNextRequest();

        $second = app(FormAssets::class);

        $this->assertSame([], $this->minifyCache($second));

        $second->render('scripts');

        $this->assertCount(1, $this->minifyCache($second));
        $this->assertStringNotContainsString('scope-one', $second->render('scripts'));
    }
}
