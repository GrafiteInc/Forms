<?php

namespace Tests\Unit;

use Grafite\Forms\Builders\AttributeBuilder;
use Tests\TestCase;

class AttributeBuilderTest extends TestCase
{
    protected $app;

    protected $builder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->builder = app(AttributeBuilder::class);
    }

    public function test_attributes()
    {
        $test = $this->builder->render([
            'placeholder' => 'thing',
        ]);

        $this->assertTrue(is_string($test));
        $this->assertEquals('placeholder="thing"', $test);
    }

    public function test_attribute_element()
    {
        $test = $this->builder->attributeElement('placeholder', 'thing');

        $this->assertTrue(is_string($test));
        $this->assertEquals('placeholder="thing"', $test);
    }

    public function test_aria_and_role_attributes()
    {
        $test = $this->builder->render([
            'aria-label' => 'Genre',
            'aria-describedby' => 'genre-help',
            'role' => 'combobox',
        ]);

        $this->assertEquals('aria-label="Genre" aria-describedby="genre-help" role="combobox"', $test);
    }

    public function test_boolean_aria_states_render_as_tokens()
    {
        $this->assertEquals('aria-hidden="true"', $this->builder->attributeElement('aria-hidden', true));
        $this->assertEquals('aria-expanded="false"', $this->builder->attributeElement('aria-expanded', false));
    }

    public function test_unknown_attributes_are_still_dropped()
    {
        $this->assertEquals('', $this->builder->render(['onfoo' => 'x', 'ariax' => 'y']));
    }
}
