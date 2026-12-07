<?php

namespace Tests\Unit;

use Grafite\Forms\Fields\AutoSuggest;
use Grafite\Forms\Fields\AutoSuggestSelect;
use Grafite\Forms\Fields\Bootstrap\DropdownSelect;
use Grafite\Forms\Fields\Bootstrap\SearchableDropdownSelect;
use Grafite\Forms\Fields\Bootstrap\Select2;
use Grafite\Forms\Fields\Bootstrap\SimpleDatalist;
use Grafite\Forms\Fields\Bootstrap\SimpleSelect;
use Grafite\Forms\Fields\Bootstrap\StatusSelect;
use Grafite\Forms\Fields\Capture;
use Grafite\Forms\Fields\Checkbox;
use Grafite\Forms\Fields\CheckboxInline;
use Grafite\Forms\Fields\Code;
use Grafite\Forms\Fields\Color;
use Grafite\Forms\Fields\CustomFile;
use Grafite\Forms\Fields\Datalist;
use Grafite\Forms\Fields\Date;
use Grafite\Forms\Fields\DatetimeLocal;
use Grafite\Forms\Fields\Decimal;
use Grafite\Forms\Fields\Dropzone;
use Grafite\Forms\Fields\DualRange;
use Grafite\Forms\Fields\Email;
use Grafite\Forms\Fields\Field;
use Grafite\Forms\Fields\File;
use Grafite\Forms\Fields\HasMany;
use Grafite\Forms\Fields\HasOne;
use Grafite\Forms\Fields\Hidden;
use Grafite\Forms\Fields\Image;
use Grafite\Forms\Fields\Location;
use Grafite\Forms\Fields\Month;
use Grafite\Forms\Fields\Number;
use Grafite\Forms\Fields\Password;
use Grafite\Forms\Fields\PasswordWithReveal;
use Grafite\Forms\Fields\Pin;
use Grafite\Forms\Fields\Quill2;
use Grafite\Forms\Fields\Radio;
use Grafite\Forms\Fields\RadioInline;
use Grafite\Forms\Fields\Range;
use Grafite\Forms\Fields\Search;
use Grafite\Forms\Fields\Select;
use Grafite\Forms\Fields\Signature;
use Grafite\Forms\Fields\Telephone;
use Grafite\Forms\Fields\Text;
use Grafite\Forms\Fields\TextArea;
use Grafite\Forms\Fields\Time;
use Grafite\Forms\Fields\Typeahead;
use Grafite\Forms\Fields\Url;
use Grafite\Forms\Fields\Week;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class FieldTest extends TestCase
{
    public function test_text()
    {
        $field = Text::make('address', [
            'placeholder' => 'address',
        ])->toArray();

        $this->assertEquals('address', $field['attributes']['placeholder']);
    }

    public function test_email()
    {
        $field = Email::make('address', [
            'placeholder' => 'address',
        ])->toArray();

        $this->assertEquals('address', $field['attributes']['placeholder']);
    }

    public function test_checkbox()
    {
        $field = Checkbox::make('wants_emails', [
            'placeholder' => 'wants_emails',
        ])->toArray();

        $this->assertEquals('wants_emails', $field['attributes']['placeholder']);
    }

    public function test_checkbox_inline()
    {
        $field = CheckboxInline::make('field')->toArray();

        $this->assertEquals('', $field['attributes']['class']);
    }

    public function test_checkbox_inline_attributes()
    {
        $field = CheckboxInline::make('checkbox-field')
            ->required()
            ->placeholder('bam')
            ->toArray();

        $this->assertEquals('', $field['attributes']['class']);
        $this->assertEquals('bam', $field['attributes']['placeholder']);
    }

    public function test_color()
    {
        $field = Color::make('field')->toArray();

        $this->assertEquals('color', $field['type']);
    }

    public function test_code()
    {
        $field = Code::make('field')->option('theme', 'dark')->toArray();

        $this->assertEquals('dark', $field['options']['theme']);
    }

    public function test_custom_file()
    {
        $field = CustomFile::make('field')->toArray();

        $this->assertEquals('custom-file', $field['type']);
    }

    public function test_date()
    {
        $field = Date::make('field')->toArray();

        $this->assertEquals('date', $field['type']);
        $this->assertEquals('Y-m-d', $field['format']);
    }

    public function test_datetime_local()
    {
        $field = DatetimeLocal::make('field')->toArray();

        $this->assertEquals('datetime-local', $field['type']);
        $this->assertEquals('Y-m-d\TH:i', $field['format']);
    }

    public function test_decimal()
    {
        $field = Decimal::make('field')->toArray();

        $this->assertEquals('number', $field['type']);
    }

    public function test_field()
    {
        $field = Field::make('field')->toArray();

        $this->assertEquals('text', $field['type']);
    }

    public function test_file()
    {
        $field = File::make('field')->toArray();

        $this->assertEquals('file', $field['type']);
    }

    public function test_has_many()
    {
        $field = HasMany::make('field')->toArray();

        $this->assertEquals('relationship', $field['type']);
    }

    public function test_has_one()
    {
        $field = HasOne::make('field')->toArray();

        $this->assertEquals('relationship', $field['type']);
    }

    public function test_hidden()
    {
        $field = Hidden::make('field')->toArray();

        $this->assertEquals('hidden', $field['type']);
    }

    public function test_image()
    {
        $field = Image::make('field')->toArray();

        $this->assertEquals('image', $field['type']);
    }

    public function test_month()
    {
        $field = Month::make('field')->toArray();

        $this->assertEquals('month', $field['type']);
    }

    public function test_number()
    {
        $field = Number::make('field')->toArray();

        $this->assertEquals('number', $field['type']);
    }

    public function test_password()
    {
        $field = Password::make('field')->toArray();

        $this->assertEquals('password', $field['type']);
    }

    public function test_radio()
    {
        $field = Radio::make('field')->toArray();

        $this->assertEquals('radio', $field['type']);
    }

    public function test_radio_inline()
    {
        $field = RadioInline::make('field')->toArray();

        $this->assertEquals('radio', $field['type']);
        $this->assertEquals('form-check-input', $field['attributes']['class']);
    }

    public function test_range()
    {
        $field = Range::make('field')->toArray();

        $this->assertEquals('range', $field['type']);
    }

    public function test_select()
    {
        $field = Select::make('field', [
            'options' => [
                'joe' => 'joe',
                'john' => 'john',
                'katie' => 'katie',
            ],
        ])->toArray();

        $this->assertEquals('select', $field['type']);
        $this->assertEquals('joe', $field['options']['joe']);
    }

    public function test_select2()
    {
        $field = Select2::make('field', [
            'options' => [
                'joe' => 'joe',
                'john' => 'john',
                'katie' => 'katie',
            ],
        ])->searchable()->toArray();

        $this->assertStringContainsString('minimumResultsForSearch: _config.searchable ? 3 : Infinity,', $field['assets']['js']);
        $this->assertEquals('select', $field['type']);
        $this->assertEquals('joe', $field['options']['joe']);
    }

    public function test_simple_select()
    {
        $field = SimpleSelect::make('field', [
            'options' => [
                'joe' => 'joe',
                'john' => 'john',
                'katie' => 'katie',
            ],
        ])->searchable()->toArray();

        $this->assertStringContainsString('.bs-select', $field['assets']['styles']);
        $this->assertStringContainsString('_formsjs_bootstrapCustomSelectField', $field['assets']['js']);
        $this->assertEquals('select', $field['type']);
        $this->assertEquals('joe', $field['options']['joe']);
    }

    public function test_status_select()
    {
        $indicators = [
            'open' => ['color' => 'success', 'status' => 'Active'],
            'closed' => ['color' => 'danger', 'status' => 'Inactive'],
        ];

        $field = StatusSelect::make('status', [
            'options' => [
                'Open' => 'open',
                'Closed' => 'closed',
            ],
            'indicators' => $indicators,
        ])->toArray();

        $this->assertEquals('select', $field['type']);
        $this->assertEquals('open', $field['options']['Open']);
        $this->assertEquals('form-select', $field['attributes']['class']);
        $this->assertEquals('_formsjs_statusSelectField', $field['attributes']['data-formsjs-onload']);
        $this->assertEquals($indicators, json_decode($field['attributes']['data-formsjs-onload-data'], true));
        $this->assertArrayNotHasKey('indicators', $field['attributes']);
        $this->assertStringContainsString('window._formsjs_statusSelectField', $field['assets']['js']);
        $this->assertStringContainsString('.status-select-dot', $field['assets']['styles']);

        $rendered = (string) StatusSelect::make('status', [
            'options' => [
                'Open' => 'open',
                'Closed' => 'closed',
            ],
            'indicators' => $indicators,
        ]);

        $this->assertStringContainsString('<select', $rendered);
        $this->assertStringContainsString('class="form-select"', $rendered);
        $this->assertStringContainsString('data-formsjs-onload="_formsjs_statusSelectField"', $rendered);
        $this->assertStringContainsString('<option value="open">Open</option>', $rendered);
        $this->assertStringNotContainsString('indicators=', $rendered);
    }

    public function test_status_select_without_indicators()
    {
        $field = StatusSelect::make('status', [
            'options' => [
                'Open' => 'open',
            ],
        ])->toArray();

        $this->assertEquals('{}', $field['attributes']['data-formsjs-onload-data']);
    }

    public function test_dropdown_select()
    {
        $options = [
            'Open' => 'open',
            'Closed' => 'closed',
        ];

        $field = DropdownSelect::make('status', [
            'options' => $options,
        ])->toArray();

        $this->assertEquals('select', $field['type']);
        $this->assertEquals('open', $field['options']['Open']);
        $this->assertEquals('form-select', $field['attributes']['class']);
        $this->assertEquals('_formsjs_dropdownSelectField', $field['attributes']['data-formsjs-onload']);
        $this->assertStringContainsString('window._formsjs_dropdownSelectField', $field['assets']['js']);
        $this->assertStringContainsString('.dropdown-select', $field['assets']['styles']);

        $rendered = (string) DropdownSelect::make('status', [
            'options' => $options,
        ]);

        $this->assertStringContainsString('<select', $rendered);
        $this->assertStringContainsString('class="form-select"', $rendered);
        $this->assertStringContainsString('data-formsjs-onload="_formsjs_dropdownSelectField"', $rendered);
        $this->assertStringContainsString('<option value="open">Open</option>', $rendered);
        $this->assertStringNotContainsString('data-formsjs-onload-data', $rendered);
    }

    public function test_dropdown_select_with_null_value()
    {
        $rendered = (string) DropdownSelect::make('status', [
            'options' => [
                'Open' => 'open',
            ],
            'null_value' => true,
            'null_label' => 'Pick one',
        ]);

        $this->assertMatchesRegularExpression('/<select[^>]*><option value="" selected>Pick one<\/option><option value="open">Open<\/option>/', $rendered);
    }

    public function test_searchable_dropdown_select()
    {
        $options = [
            'Open' => 'open',
            'Closed' => 'closed',
        ];

        $field = SearchableDropdownSelect::make('status', [
            'options' => $options,
        ])->toArray();

        $this->assertEquals('select', $field['type']);
        $this->assertEquals('open', $field['options']['Open']);
        $this->assertEquals('form-select', $field['attributes']['class']);
        $this->assertEquals('_formsjs_dropdownSelectField', $field['attributes']['data-formsjs-onload']);
        $this->assertEquals([
            'search' => true,
            'placeholder' => 'Search...',
            'noResults' => 'No results found',
        ], json_decode($field['attributes']['data-formsjs-onload-data'], true));
        $this->assertStringContainsString('window._formsjs_dropdownSelectField', $field['assets']['js']);
        $this->assertStringContainsString('dropdown-select-search', $field['assets']['js']);
        $this->assertStringContainsString('.dropdown-select-search', $field['assets']['styles']);

        $rendered = (string) SearchableDropdownSelect::make('status', [
            'options' => $options,
        ]);

        $this->assertStringContainsString('<select', $rendered);
        $this->assertStringContainsString('class="form-select"', $rendered);
        $this->assertStringContainsString('data-formsjs-onload="_formsjs_dropdownSelectField"', $rendered);
        $this->assertStringContainsString('data-formsjs-onload-data=', $rendered);
        $this->assertStringContainsString('<option value="open">Open</option>', $rendered);
    }

    public function test_searchable_dropdown_select_custom_labels()
    {
        $field = SearchableDropdownSelect::make('status', [
            'options' => [
                'Open' => 'open',
            ],
            'search_placeholder' => 'Find a status',
            'no_results_label' => 'Nothing matches',
        ])->toArray();

        $config = json_decode($field['attributes']['data-formsjs-onload-data'], true);

        $this->assertEquals('Find a status', $config['placeholder']);
        $this->assertEquals('Nothing matches', $config['noResults']);
        $this->assertArrayNotHasKey('search_placeholder', $field['attributes']);
        $this->assertArrayNotHasKey('no_results_label', $field['attributes']);

        $rendered = (string) SearchableDropdownSelect::make('status', [
            'options' => [
                'Open' => 'open',
            ],
            'search_placeholder' => 'Find a status',
            'no_results_label' => 'Nothing matches',
        ]);

        $this->assertStringNotContainsString('search_placeholder=', $rendered);
        $this->assertStringNotContainsString('no_results_label=', $rendered);
    }

    public function test_select_with_options_method()
    {
        $field = Select::make('field')
            ->multiple()
            ->options([
                'joe' => 'joe',
                'john' => 'john',
                'katie' => 'katie',
            ])->toArray();

        $this->assertEquals('select', $field['type']);
        $this->assertEquals('joe', $field['options']['joe']);
        $this->assertTrue($field['attributes']['multiple']);
    }

    public function test_telephone()
    {
        $field = Telephone::make('field')->toArray();

        $this->assertEquals('tel', $field['type']);
    }

    public function test_textarea()
    {
        $field = TextArea::make('field')->toArray();

        $this->assertEquals('textarea', $field['type']);
    }

    public function test_time()
    {
        $field = Time::make('field')->toArray();

        $this->assertEquals('time', $field['type']);
    }

    public function test_dropzone()
    {
        Route::post('user/history')->name('user.history');

        $field = Dropzone::make('field')->option('route', 'user.history')->option('theme', 'dark');

        $this->assertStringContainsString('dropzone-wrapper', (string) $field);
    }

    public function test_signature()
    {
        $field = Signature::make('agreement_signature', [
            'height' => 180,
            'clear_label' => 'Reset Signature',
        ])->toArray();

        $this->assertEquals('hidden', $field['type']);
        $this->assertContains('//cdn.jsdelivr.net/npm/signature_pad@5.0.10/dist/signature_pad.umd.min.js', $field['assets']['scripts']);
        $this->assertStringContainsString('_formsjs_signatureField', $field['assets']['js']);
        $this->assertStringContainsString('Signature_{id}', $field['template']);

        $rendered = (string) Signature::make('agreement_signature', [
            'clear_label' => 'Reset Signature',
        ]);

        $this->assertStringContainsString('Signature_Agreement_signature', $rendered);
        $this->assertStringContainsString('Reset Signature', $rendered);
    }

    public function test_capture()
    {
        $field = Capture::make('profile_photo', [
            'facing_mode' => 'environment',
            'format' => 'image/png',
            'width' => 640,
            'height' => 480,
        ])->toArray();

        $this->assertEquals('hidden', $field['type']);
        $this->assertStringContainsString('_formsjs_captureField', $field['assets']['js']);
        $this->assertStringContainsString('forms-capture-wrapper', $field['assets']['styles']);
        $this->assertStringContainsString('Capture_{id}_Video', $field['template']);
        $this->assertStringContainsString('Capture_{id}_Fallback', $field['template']);
        $this->assertEquals('_formsjs_captureField', $field['attributes']['data-formsjs-onload']);
        $this->assertStringContainsString('"facingMode":"environment"', $field['attributes']['data-formsjs-onload-data']);
        $this->assertStringContainsString('"format":"image\/png"', $field['attributes']['data-formsjs-onload-data']);
        $this->assertStringContainsString('"fileName":"capture.png"', $field['attributes']['data-formsjs-onload-data']);
        $this->assertStringContainsString('"asFile":false', $field['attributes']['data-formsjs-onload-data']);

        $this->assertArrayNotHasKey('facing_mode', $field['attributes']);
        $this->assertArrayNotHasKey('as_file', $field['attributes']);
        $this->assertArrayNotHasKey('quality', $field['attributes']);

        $rendered = (string) Capture::make('profile_photo', [
            'width' => 640,
            'height' => 480,
        ]);

        $this->assertStringContainsString('Capture_Profile_photo', $rendered);
        $this->assertStringContainsString('type="hidden"', $rendered);
        $this->assertStringContainsString('aspect-ratio: 640 / 480;', $rendered);

        // The fallback picker must never be submitted alongside the hidden
        // input, so it carries no name.
        $this->assertStringContainsString('<input type="file" id="Capture_Profile_photo_Fallback"', $rendered);
        $this->assertStringNotContainsString('name="profile_photo" type="file"', $rendered);
    }

    public function test_capture_as_file()
    {
        $field = Capture::make('profile_photo', [
            'as_file' => true,
            'facing_mode' => 'environment',
        ])->toArray();

        $this->assertEquals('file', $field['type']);
        $this->assertEquals('image', $field['factory']);
        $this->assertEquals('image/*', $field['attributes']['accept']);
        $this->assertEquals('environment', $field['attributes']['capture']);
        $this->assertStringContainsString('"asFile":true', $field['attributes']['data-formsjs-onload-data']);
        $this->assertStringNotContainsString('Capture_{id}_Fallback', $field['template']);

        $rendered = (string) Capture::make('profile_photo', [
            'as_file' => true,
            'facing_mode' => 'environment',
        ]);

        $this->assertStringContainsString('type="file"', $rendered);
        $this->assertStringContainsString('accept="image/*"', $rendered);
        $this->assertStringContainsString('capture="environment"', $rendered);
        $this->assertStringContainsString('Capture_Profile_photo_Video', $rendered);

        // The named file input is the fallback picker in file mode, so there
        // is no second unnamed one.
        $this->assertEquals(1, substr_count($rendered, 'type="file"'));
    }

    public function test_location()
    {
        $field = Location::make('location', [
            'button_label' => 'Find me',
            'precision' => 4,
            'high_accuracy' => true,
        ])->toArray();

        $this->assertEquals('text', $field['type']);
        $this->assertStringContainsString('_formsjs_locationField', $field['assets']['js']);
        $this->assertStringContainsString('forms-location-error', $field['assets']['styles']);
        $this->assertEquals('_formsjs_locationField', $field['attributes']['data-formsjs-onload']);
        $this->assertStringContainsString('"precision":4', $field['attributes']['data-formsjs-onload-data']);
        $this->assertStringContainsString('"enableHighAccuracy":true', $field['attributes']['data-formsjs-onload-data']);

        $this->assertArrayNotHasKey('button_label', $field['attributes']);
        $this->assertArrayNotHasKey('precision', $field['attributes']);
        $this->assertArrayNotHasKey('high_accuracy', $field['attributes']);

        $rendered = (string) Location::make('location', [
            'button_label' => 'Find me',
        ]);

        $this->assertStringContainsString('Location_Location_Button', $rendered);
        $this->assertStringContainsString('Find me', $rendered);
        $this->assertStringContainsString('type="text"', $rendered);
        $this->assertStringContainsString('placeholder="latitude,longitude"', $rendered);
        $this->assertStringContainsString('forms-location-error', $rendered);
    }

    public function test_location_escapes_button_label()
    {
        $rendered = (string) Location::make('location', [
            'button_label' => '<script>x</script>',
        ]);

        $this->assertStringNotContainsString('<script>x</script>', $rendered);
        $this->assertStringContainsString('&lt;script&gt;x&lt;/script&gt;', $rendered);
    }

    public function test_quill2_mention_limits()
    {
        $field = Quill2::make('history', [
            'toolbars' => ['basic'],
            'mention_ats' => [['id' => 1, 'value' => 'Anna']],
            'mention_max_items' => 10,
            'mention_debounce' => 50,
        ])->toArray();

        $this->assertArrayNotHasKey('mention_max_items', $field['attributes']);
        $this->assertArrayNotHasKey('mention_debounce', $field['attributes']);
        $this->assertStringContainsString('_mentionTimer', $field['assets']['js']);

        $config = json_decode(Quill2::onLoadJsData('History', [
            'toolbars' => ['basic'],
            'mention_max_items' => 10,
            'mention_debounce' => 50,
        ]), true);

        $this->assertEquals(10, $config['mentionMaxItems']);
        $this->assertEquals(50, $config['mentionDebounce']);

        $defaults = json_decode(Quill2::onLoadJsData('History', [
            'toolbars' => ['basic'],
        ]), true);

        $this->assertEquals(15, $defaults['mentionMaxItems']);
        $this->assertEquals(200, $defaults['mentionDebounce']);
    }

    public function test_dual_range()
    {
        $field = DualRange::make('price', [
            'min' => 0,
            'max' => 500,
            'step' => 5,
            'lower_value' => 100,
            'upper_value' => 400,
            'prefix' => '$',
        ])->toArray();

        $this->assertEquals('hidden', $field['type']);
        $this->assertStringContainsString('_formsjs_dualRangeField', $field['assets']['js']);
        $this->assertStringContainsString('dual-range-input', $field['assets']['styles']);
        $this->assertStringContainsString('DualRange_{id}', $field['template']);
        $this->assertStringContainsString('"prefix":"$"', $field['attributes']['data-formsjs-onload-data']);
        $this->assertEquals('_formsjs_dualRangeField', $field['attributes']['data-formsjs-onload']);

        $rendered = (string) DualRange::make('price', [
            'min' => 0,
            'max' => 500,
            'lower_value' => 100,
            'upper_value' => 400,
        ]);

        $this->assertStringContainsString('DualRange_Price', $rendered);
        $this->assertStringContainsString('type="range"', $rendered);
        $this->assertStringContainsString('value="100"', $rendered);
        $this->assertStringContainsString('value="400"', $rendered);
    }

    public function test_pin()
    {
        $field = Pin::make('code', [
            'length' => 4,
            'mode' => 'alphanumeric',
        ])->toArray();

        $this->assertEquals('hidden', $field['type']);
        $this->assertEquals('_formsjs_pinField', $field['attributes']['data-formsjs-onload']);
        $this->assertStringContainsString('_formsjs_pinField', $field['assets']['js']);
        $this->assertStringContainsString('forms-pin-input', $field['assets']['styles']);
        $this->assertStringContainsString('Pin_{id}', $field['template']);
        $this->assertStringContainsString('"length":4', $field['attributes']['data-formsjs-onload-data']);
        $this->assertStringContainsString('[^A-Za-z0-9]', $field['attributes']['data-formsjs-onload-data']);
        $this->assertArrayNotHasKey('length', $field['attributes']);
        $this->assertArrayNotHasKey('mode', $field['attributes']);

        $rendered = (string) Pin::make('code');

        $this->assertStringContainsString('id="Pin_Code"', $rendered);
        $this->assertStringContainsString('id="Pin_Code_0"', $rendered);
        $this->assertStringContainsString('id="Pin_Code_5"', $rendered);
        $this->assertStringNotContainsString('id="Pin_Code_6"', $rendered);
        $this->assertStringContainsString('for="Pin_Code_0"', $rendered);
        $this->assertStringContainsString('autocomplete="one-time-code"', $rendered);
        $this->assertStringContainsString('inputmode="numeric"', $rendered);
        $this->assertStringContainsString('maxlength="1"', $rendered);
    }

    public function test_url()
    {
        $field = Url::make('field')->toArray();

        $this->assertEquals('url', $field['type']);
    }

    public function test_week()
    {
        $field = Week::make('field')->toArray();

        $this->assertEquals('week', $field['type']);
    }

    public function test_select_options_are_escaped()
    {
        $payload = '"><img src=x onerror=alert(1)>';

        $rendered = (string) Select::make('field')->selectOptions([
            $payload => $payload,
        ]);

        $escaped = '&quot;&gt;&lt;img src=x onerror=alert(1)&gt;';

        $this->assertStringContainsString('<option value="'.$escaped.'">'.$escaped.'</option>', $rendered);
        $this->assertStringNotContainsString('<img', $rendered);
    }

    public function test_datalist_options_are_escaped()
    {
        $rendered = (string) Datalist::make('field')->selectOptions([
            '"><img src=x onerror=alert(1)>',
        ]);

        $this->assertStringContainsString('<option value="&quot;&gt;&lt;img src=x onerror=alert(1)&gt;">', $rendered);
        $this->assertStringNotContainsString('<img', $rendered);
    }

    public function test_suggestion_scripts_do_not_write_option_data_as_html()
    {
        foreach ([AutoSuggest::class, AutoSuggestSelect::class] as $field) {
            $js = $field::js('field', []);

            $this->assertStringNotContainsString('innerHTML', $js, $field);
            $this->assertStringContainsString('_strong.textContent', $js, $field);
            $this->assertStringContainsString('_hidden.value', $js, $field);
        }

        $js = SimpleDatalist::js('field', []);

        $this->assertStringNotContainsString('innerHTML', $js);
        $this->assertStringContainsString('c.textContent = _config.options[j]', $js);
    }

    public function test_datalist()
    {
        $field = Datalist::make('field')->selectOptions([
            'Batman',
            'Superman',
            'Black Panther',
        ])->value('Batman');

        $this->assertEquals('<div class="form-group"><label class="control-label" for="Field">Field</label><input type="search" class="form-control" id="Field" value="Batman" name="field" list="Field-list"><datalist id="Field-list"><option value="Batman"><option value="Superman"><option value="Black Panther"></datalist></div>', (string) $field);
    }

    public function test_search()
    {
        $field = Search::make('field')->value('Batman');

        $this->assertEquals('<div class="form-group"><label class="control-label" for="Field">Field</label><input class="form-control" id="Field" name="field" type="search" value="Batman"></div>', (string) $field);
    }

    public function test_typeahead()
    {
        $field = Typeahead::make('names', [
            'matches' => json_encode(['Alfred', 'Jarvis']),
        ])->toArray();

        $this->assertEquals(json_encode(['Alfred', 'Jarvis']), $field['options']['matches']);
        $this->assertStringContainsString('typeahead__container', $field['template']);
    }

    public function test_password_with_reveal()
    {
        $field = PasswordWithReveal::make('names', [
            'toggle-classes' => 'foo-bar-biz',
        ])
            ->option('toggle-selector', 'pwYoYo')
            ->option('toggle', 'fooBar')
            ->toArray();

        $this->assertContains('toggle-classes', array_keys($field['options']));
        $this->assertContains('toggle-selector', array_keys($field['options']));
        $this->assertContains('toggle', array_keys($field['options']));
    }

    public function test_password_with_reveal_template()
    {
        $field = PasswordWithReveal::make('password', [
            'toggle-classes' => 'foo-bar-biz',
        ])
            ->value('wtf')
            ->attribute('data-bad', 'good')
            ->option('toggle-selector', 'pwYoYo')
            ->option('toggle', 'fooBar');

        $this->assertStringContainsString('<input class="form-control" id="Password" data-bad="good" data-formsjs-onload-data="pwYoYo" data-formsjs-onload="_formsjs_passwordWithRevealField" name="password" type="password" value="">', (string) $field);
        $this->assertStringContainsString('<button tabindex="-1" type="button" class="pwYoYo-Password foo-bar-biz">fooBar</button>', (string) $field);
    }
}
