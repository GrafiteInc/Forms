<?php

namespace Grafite\Forms\Services;

use Grafite\Forms\Traits\HasErrorBag;
use Grafite\Forms\Traits\HasLivewire;

/**
 * FormMaker helper to make table and object form mapping easy.
 */
class FormMaker
{
    use HasErrorBag;
    use HasLivewire;

    /**
     * Map of database column type names (as reported by each driver's
     * schema builder) to normalized form field types. Unknown types
     * fall back to "text" in getNormalizedType().
     */
    private const COLUMN_TYPES = [
        // Integers (SQLite, MySQL, Postgres, SQL Server)
        'number' => 'number',
        'integer' => 'number',
        'int' => 'number',
        'tinyint' => 'number',
        'smallint' => 'number',
        'mediumint' => 'number',
        'bigint' => 'number',
        'int2' => 'number',
        'int4' => 'number',
        'int8' => 'number',
        'year' => 'number',

        // Booleans (stored as integers by most drivers)
        'boolean' => 'number',
        'bool' => 'number',
        'bit' => 'number',

        // Decimals
        'float' => 'decimal',
        'float4' => 'decimal',
        'float8' => 'decimal',
        'double' => 'decimal',
        'real' => 'decimal',
        'decimal' => 'decimal',
        'numeric' => 'decimal',
        'money' => 'decimal',

        // Short strings
        'string' => 'text',
        'varchar' => 'text',
        'nvarchar' => 'text',
        'char' => 'text',
        'nchar' => 'text',
        'bpchar' => 'text',
        'guid' => 'text',
        'uuid' => 'text',
        'uniqueidentifier' => 'text',
        'enum' => 'text',
        'json' => 'text',
        'jsonb' => 'text',

        // Long strings
        'text' => 'textarea',
        'ntext' => 'textarea',
        'tinytext' => 'textarea',
        'mediumtext' => 'textarea',
        'longtext' => 'textarea',

        // Dates and times
        'date' => 'date',
        'datetime' => 'datetime-local',
        'datetime2' => 'datetime-local',
        'datetimetz' => 'datetime-local',
        'datetimeoffset' => 'datetime-local',
        'timestamp' => 'datetime-local',
        'timestamptz' => 'datetime-local',
        'time' => 'time',
        'timetz' => 'time',
    ];

    protected $columns = 1;

    protected $maxColumns = 6;

    protected $sections = [];

    protected $steps = [];

    protected $orientation;

    protected $withJsValidation = false;

    protected $fieldMaker;

    protected $fieldAssets;

    public $formAssets;

    public $connection;

    public $errorBag;

    public $withLivewire = false;

    public $livewireOnKeydown = false;

    public $livewireOnChange = false;

    public function __construct()
    {
        $this->fieldMaker = app(FieldMaker::class);
        $this->formAssets = app(FormAssets::class);
        $this->connection = config('database.default');

        if (is_null($this->orientation)) {
            $this->orientation = config('forms.form.orientation', 'vertical');
        }
    }

    /**
     * Per-instance memo of resolved config values. Config does not change
     * within a request, so each key is resolved from the container once.
     *
     * @var array<string, mixed>
     */
    protected $configCache = [];

    /**
     * Resolve a config value once per instance.
     *
     * @param  string  $key
     * @param  mixed  $default
     * @return mixed
     */
    protected function cfg($key, $default = null)
    {
        if (! array_key_exists($key, $this->configCache)) {
            $this->configCache[$key] = config($key, $default);
        }

        return $this->configCache[$key];
    }

    /**
     * Set the form maker connection.
     *
     * @param  string  $connection
     */
    public function setConnection($connection)
    {
        $this->connection = $connection;

        return $this;
    }

    /**
     * Set the columns of the form
     *
     * @param  int  $columns
     */
    public function setColumns($columns)
    {
        $this->columns = $columns;

        return $this;
    }

    /**
     * Set the columns of the form
     *
     * @param  int  $maxColumns
     */
    public function setMaxColumns($maxColumns)
    {
        $this->maxColumns = $maxColumns;

        return $this;
    }

    /**
     * Set the sections of the form
     *
     * @param  array  $sections
     */
    public function setSections($sections)
    {
        $this->sections = $sections;

        return $this;
    }

    /**
     * Set the steps of the form
     *
     * @param  array  $steps
     */
    public function setSteps($steps)
    {
        $this->steps = $steps;

        return $this;
    }

    /**
     * Set the columns of the form
     *
     * @param  int  $columns
     */
    public function setOrientation($orientation)
    {
        $this->fieldMaker->orientation = $orientation;

        return $this;
    }

    /**
     * Set if the form uses js validation
     *
     * @param  bool  $withJsValidation
     */
    public function setJsValidation($withJsValidation)
    {
        $this->withJsValidation = $withJsValidation;

        return $this;
    }

    /**
     * Generate a form from a table.
     *
     * @param  string  $table  Table name
     * @param  array  $fields  Field configs
     * @return string
     */
    public function fromTable($table, $fields = [])
    {
        $fieldCollection = [];

        if (empty($fields)) {
            $fields = $this->getTableAsFields($table);
        }

        $fields = $this->cleanupIdAndTimeStamps($fields);

        foreach ($fields as $column => $columnConfig) {
            if (is_numeric($column)) {
                $column = $columnConfig;
            }

            $this->setAssets($columnConfig);

            $fieldCollection[$column] = $this->fieldMaker
                ->setErrorBag($this->errorBag)
                ->setLivewire($this->withLivewire)
                ->setLivewireOnKeydown($this->livewireOnKeydown)
                ->setLivewireOnChange($this->livewireOnChange)
                ->make($column, $columnConfig);
        }

        $this->defaultJs();

        return $this->buildUsingColumns($fieldCollection);
    }

    /**
     * Generate a form from just the fields.
     *
     * @param  string  $table  Table name
     * @param  array  $fields  Field configs
     * @return string
     */
    public function fromFields($fields = [])
    {
        $fieldCollection = [];

        foreach ($fields as $column => $fieldConfig) {
            if (is_numeric($column)) {
                $column = $fieldConfig->name;
                $fieldConfig = $fieldConfig->toArray();
            }

            $this->setAssets($fieldConfig);

            $fieldCollection[$column] = $this->fieldMaker
                ->setErrorBag($this->errorBag)
                ->setLivewire($this->withLivewire)
                ->setLivewireOnKeydown($this->livewireOnKeydown)
                ->setLivewireOnChange($this->livewireOnChange)
                ->make($column, $fieldConfig);
        }

        $this->defaultJs();

        return $this->buildUsingColumns($fieldCollection);
    }

    /**
     * Build the form from an object.
     *
     * @param  object  $object  An object to base the form off
     * @param  array  $fields  Field configs
     * @return string
     */
    public function fromObject($object, $fields = [])
    {
        $fieldCollection = [];

        if (empty($fields)) {
            $fields = is_array($object['attributes']) ? array_keys($object['attributes']) : [];
        }

        foreach ($fields as $column => $columnConfig) {
            if (is_numeric($column)) {
                $column = $columnConfig;
            }

            if ($column === 'id') {
                $columnConfig = [
                    'type' => 'hidden',
                ];
            }

            $this->setAssets($columnConfig);

            $fieldCollection[$column] = $this->fieldMaker
                ->setErrorBag($this->errorBag)
                ->setLivewire($this->withLivewire)
                ->setLivewireOnKeydown($this->livewireOnKeydown)
                ->setLivewireOnChange($this->livewireOnChange)
                ->make($column, $columnConfig, $object);
        }

        $this->defaultJs();

        return $this->buildUsingColumns($fieldCollection);
    }

    /**
     * In cases where data is unknown
     *
     * @param  array  $fields
     * @param  array|object  $data
     * @return string
     */
    public function fromFieldsOrObject($fields, $data)
    {
        if (! is_null($data)) {
            return $this->fromObject($data, $fields);
        }

        return $this->fromFields($fields);
    }

    /**
     * Cleanup the ID and TimeStamp columns.
     *
     * @param  array  $columns
     * @return array
     */
    public function cleanupIdAndTimeStamps($columns)
    {
        unset($columns['id'], $columns['created_at'], $columns['updated_at'], $columns['deleted_at']);

        return $columns;
    }

    /**
     * Build based on the columns wanted
     *
     * @param  array  $formBuild
     * @param  string  $columns
     * @return string
     */
    private function buildUsingColumns($formBuild)
    {
        switch ($this->columns) {
            case 1:
                return implode('', $formBuild);

            case 2:
                return $this->buildColumnForm($formBuild, 2);

            case 3:
                return $this->buildColumnForm($formBuild, 3);

            case 4:
                return $this->buildColumnForm($formBuild, 4);

            case 6:
                return $this->buildColumnForm($formBuild, 6);

            case 'sections':
                return $this->buildColumnForm($formBuild, null);

            case 'steps':
                return $this->buildColumnForm($formBuild, null, true);

            default:
                return implode('', $formBuild);
        }
    }

    /**
     * Set the assets of the form for render
     *
     * @param  array  $columnConfig
     * @return void
     */
    public function setAssets($columnConfig)
    {
        if (isset($columnConfig['assets'])) {
            $this->formAssets->addJs($columnConfig['assets']['js'] ?? '');
            $this->formAssets->addStyles($columnConfig['assets']['styles'] ?? '');
            $this->formAssets->addScripts($columnConfig['assets']['scripts'] ?? []);
            $this->formAssets->addStylesheets($columnConfig['assets']['stylesheets'] ?? []);
        }
    }

    /**
     * Set the form JavaScript
     *
     * @param  array  $scripts
     * @return self
     */
    public function setFormJs($scripts)
    {
        if (! is_null($scripts)) {
            $this->formAssets->addJs($scripts);
        }

        return $this;
    }

    /**
     * Set the form styles
     *
     * @param  string  $styles
     * @return self
     */
    public function setFormStyles($styles)
    {
        if (! is_null($styles)) {
            $this->formAssets->addStyles($styles);
        }

        return $this;
    }

    /**
     * The default JS for form validation
     *
     * @return void
     */
    public function defaultJs()
    {
        $ajaxMethod = config('forms.global-ajax-method', 'ajax');
        $formValidationClass = config('forms.form.invalid-input-class', 'is-invalid');
        $validationErrorFeedbackClass = config('forms.form.invalid-feedback', 'invalid-feedback');

        $defaultJavaScript = str_replace('_ajaxMethod', $ajaxMethod, $this->readJavaScriptFile('default.js'));

        $validationJavaScript = $this->readJavaScriptFile('validation.js');
        $formValidation = str_replace('_formValidationClass', $formValidationClass, $validationJavaScript);
        $formValidation = str_replace('_validationErrorFeedbackClass', $validationErrorFeedbackClass, $formValidation);

        if ($this->withJsValidation) {
            $this->formAssets->addJs($formValidation);
        }

        $this->formAssets->addJs($defaultJavaScript);
    }

    /**
     * Read a bundled JavaScript file through the shared FormAssets
     * cache, so the same file is only read from disk once.
     *
     * @param  string  $file
     * @return string
     */
    protected function readJavaScriptFile($file)
    {
        return FormAssets::bundledJavaScript($file);
    }

    /**
     * Get table columns as fields
     *
     * @param  string  $table
     * @return array
     */
    public function getTableAsFields($table)
    {
        $fields = [];

        $tableColumns = $this->getTableColumns($table, true);

        $tableColumns = $this->cleanupIdAndTimeStamps($tableColumns);

        foreach ($tableColumns as $column => $value) {
            $fields[$column] = [
                'type' => $this->getNormalizedType($value['type']),
            ];
        }

        return $fields;
    }

    /**
     * Build a section of fields
     *
     * @param  array  $fields
     * @param  int|null  $columns
     * @param  string  $label
     * @return string
     */
    private function buildSection($fields, $columns, $label = null)
    {
        $formChunks = [];
        $newFormBuild = [];

        // We move all hidden fields to the bottom to not interfere
        // with the layout of columns.
        $fields = collect($fields)->sortBy(function ($element) {
            if (str_contains($element, 'type="hidden"')) {
                return 4;
            }

            return 1;
        })->toArray();

        $columns = $this->getColumns($columns, $fields);

        if (! empty($fields)) {
            $formChunks = array_chunk($fields, $columns);
        }

        $columnBase = $this->cfg('forms.form.sections.column-base', 'col-md-');
        $rowClass = $this->cfg('forms.form.sections.row-class', 'row');
        $fullSizeColumn = $this->cfg('forms.form.sections.full-size-column', 'col-md-12');
        $headerSpacing = $this->cfg('forms.form.sections.header-spacing', 'mt-2 mb-2');

        if (! is_null($label)) {
            $newFormBuild[] = '<div class="'.$rowClass.'">';
            $newFormBuild[] = '<div class="'.$fullSizeColumn.'"><h4 class="'.$headerSpacing.'">'.$label.'</h4><hr></div>';
            $newFormBuild[] = '</div>';
        }

        foreach ($formChunks as $chunk) {
            $newFormBuild[] = '<div class="'.$rowClass.'">';

            foreach ($chunk as $element) {
                $class = '';

                if (! str_contains($element, 'type="hidden"')) {
                    $class = $columnBase.(12 / $columns);
                }

                $newFormBuild[] = '<div class="'.$class.'">';
                $newFormBuild[] = $element;
                $newFormBuild[] = '</div>';
            }

            $newFormBuild[] = '</div>';
        }

        return implode('', $newFormBuild);
    }

    /**
     * Build a two column form using standard bootstrap classes
     *
     * @param  array  $formBuild
     * @param  int  $columns
     * @param  bool  $isStepped
     * @return string
     */
    private function buildColumnForm($formBuild, $columns, $isStepped = false)
    {
        $formSections = [];

        if (! empty($this->sections)) {
            $this->steps = [$this->sections];
        }

        foreach ($this->steps as $step => $section) {
            if (count($this->steps) > 1) {
                $formSections[] = '<div data-step="'.($step + 1).'" class="form_step">';
            }

            foreach ($section as $key => $fields) {
                $label = is_string($key) ? $key : null;
                $inputs = $this->getFieldsAsInputs($fields, $formBuild);
                $formSections[] = $this->buildSection($inputs, $columns, $label);
            }

            if (count($this->steps) > 1) {
                $formSections[] = '</div>';
            }
        }

        return implode('', $formSections);
    }

    /**
     * Get Table Columns.
     *
     * @param  string  $table  Table name
     * @return array
     */
    public function getTableColumns($table, $allColumns = false)
    {
        // One schema query per table per request; names are mapped to
        // types locally. The schema builder applies the table prefix.
        $tableColumns = app(TableColumns::class)->columns($this->connection, $table);

        $tableTypeColumns = [];
        $badColumns = $allColumns ? [] : [
            'id' => true,
            'created_at' => true,
            'updated_at' => true,
            'deleted_at' => true,
        ];

        foreach ($tableColumns as $column => $type) {
            if (! isset($badColumns[$column])) {
                $tableTypeColumns[$column]['type'] = $type;
            }
        }

        return $tableTypeColumns;
    }

    /**
     * A list of normalized types
     *
     * @param  string  $type
     * @return string
     */
    public function getNormalizedType($type)
    {
        return self::COLUMN_TYPES[strtolower((string) $type)] ?? 'text';
    }

    protected function getColumns($columns, $fields)
    {
        if (is_null($columns)) {
            $columns = count($fields);
        }

        if ($columns >= $this->maxColumns) {
            $columns = $this->maxColumns;
        }

        return $columns;
    }

    protected function getFieldsAsInputs($fields, $formBuild)
    {
        $inputs = [];

        foreach ($fields as $field) {
            if (! is_array($field) && isset($formBuild[$field])) {
                $inputs[] = $formBuild[$field];
            }

            if (is_array($field)) {
                foreach ($field as $inputField) {
                    $inputs[] = $formBuild[$inputField];
                }
            }
        }

        return $inputs;
    }
}
