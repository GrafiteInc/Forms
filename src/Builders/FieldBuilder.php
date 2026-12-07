<?php

namespace Grafite\Forms\Builders;

use DateTime;
use Exception;
use Grafite\Forms\Traits\HasLivewire;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class FieldBuilder
{
    use HasLivewire;

    public $withLivewire = false;

    public $livewireOnKeydown = false;

    public $livewireOnChange = false;

    public $attributeBuilder;

    /**
     * Relationship fields already warned about being truncated (per request).
     *
     * @var array
     */
    protected $truncatedRelationshipWarnings = [];

    public function __construct()
    {
        $this->attributeBuilder = new AttributeBuilder;
    }

    /**
     * Create a submit button element.
     *
     * @param  string  $value
     * @param  array  $options
     * @return HtmlString
     */
    public function submit($value = null, $options = [])
    {
        return $this->makeInput('submit', null, $value, $options);
    }

    /**
     * Make an html button
     *
     * @param  string  $value
     * @param  array  $options
     * @return HtmlString
     */
    public function button($value = null, $options = [])
    {
        if (! array_key_exists('type', $options)) {
            $options['type'] = 'button';
        }

        return '<button '.$this->attributeBuilder->render($options, null, $this->withLivewire, $this->livewireOnKeydown, $this->livewireOnChange).'>'.$value.'</button>';
    }

    /**
     * Make an input string
     *
     * @param  string  $type
     * @param  string  $name
     * @param  mixed  $value
     * @param  array  $options
     * @return string
     */
    public function makeInput($type, $name, $value, $options = [])
    {
        // TODO: getFieldValue()
        if ($value instanceof DateTime) {
            $value = $value->format($options['format'] ?? 'Y-m-d');
        }

        // If a value is set in attributes, it takes precedence (overwrites the default value)
        if (isset($options['value']) && ! is_null($options['value'])) {
            $value = $options['value'];
            unset($options['value']);
        }

        if (in_array($type, ['file', 'password'])) {
            $value = null;
        }

        $attributes = $this->attributeBuilder->render($options, $name, $this->withLivewire, $this->livewireOnKeydown, $this->livewireOnChange);

        return '<input '.$attributes.' name="'.$name.'" type="'.$type.'" value="'.e($value).'">';
    }

    /**
     * Make an field string
     *
     * @param  string  $type
     * @param  string  $name
     * @param  mixed  $value
     * @param  array  $options
     * @return string
     */
    public function makeField($type, $name, $value, $options = [])
    {
        // TODO: getFieldValue()
        if ($value instanceof DateTime) {
            $value = $value->format($options['format'] ?? 'Y-m-d');
        }

        $attributes = $this->attributeBuilder->render($options, $name, $this->withLivewire, $this->livewireOnKeydown, $this->livewireOnChange);

        return '<'.$type.' '.$attributes.' name="'.$name.'" value="'.e($value).'"></'.$type.'>';
    }

    /**
     * Make text input.
     *
     * @param  array  $config
     * @param  string  $population
     * @param  mixed  $custom
     * @return string
     */
    public function makeCustomFile($name, $value, $options)
    {
        $labelText = $options['label'] ?? 'Choose file';

        if (
            (isset($options['multiple']) && $options['multiple']) ||
            (isset($options['attributes']['multiple']) && $options['attributes']['multiple'])
        ) {
            $name = $name.'[]';
            $labelText = ($labelText === 'Choose file') ? 'Choose files' : $labelText;
        }

        unset($options['class']);

        $fileLabel = config('forms.form.custom-file-label', 'custom-file-label');
        $customFileClass = config('forms.form.custom-file-input-class', 'custom-file-input');
        $customFileWrapperClass = config('forms.form.custom-file-wrapper-class', 'custom-file');

        $label = '<label class="'.$fileLabel.'" for="'.$options['attributes']['id'].'">'.$labelText.'</label>';
        $options['attributes']['class'] = $options['attributes']['class'].' '.$customFileClass;

        $attributes = $this->attributeBuilder->render($options['attributes'], $name, $this->withLivewire, $this->livewireOnKeydown, $this->livewireOnChange);

        $input = '<div class="'.$customFileWrapperClass.'">';
        $input .= '<input '.$attributes.' type="file" name="'.$name.'">';

        if (! str_starts_with((string) config('forms.bootstrap-version'), '5')) {
            $input .= $label;
        }

        $input .= '</div>';

        return $input;
    }

    /**
     * Make a textarea.
     *
     * @param  string  $name
     * @param  mixed  $value
     * @param  array  $options
     * @return string
     */
    public function makeTextarea($name, $value, $options)
    {
        $attributes = $this->attributeBuilder->render($options['attributes'], $name, $this->withLivewire, $this->livewireOnKeydown, $this->livewireOnChange);

        return '<textarea '.$attributes.' name="'.$name.'">'.e($value).'</textarea>';
    }

    /**
     * Make a inline checkbox.
     *
     * @param  string  $name
     * @param  mixed  $value
     * @param  array  $options
     * @return string
     */
    public function makeCheckboxInline($name, $value, $options)
    {
        $options['check-inline'] = true;

        return $this->makeCheckbox($name, $value, $options);
    }

    /**
     * Make a inline radio.
     *
     * @param  string  $name
     * @param  mixed  $value
     * @param  array  $options
     * @return string
     */
    public function makeRadioInline($name, $value, $options)
    {
        $options['check-inline'] = true;

        return $this->makeRadio($name, $value, $options);
    }

    /**
     * Make a select.
     *
     * @param  string  $name
     * @param  mixed  $selected
     * @param  array  $options
     * @return string
     */
    public function makeSelect($name, $selected, $options)
    {
        $selectOptions = '';

        if (isset($options['attributes']['value'])) {
            $selected = $options['attributes']['value'];
            unset($options['attributes']['value']);
        }

        if (isset($options['value']) && is_null($selected)) {
            $selected = $options['value'];
        }

        if (isset($options['value']) && ! is_null($selected)) {
            $selected = $options['value'];
        }

        if (isset($options['attributes']['multiple']) && $options['attributes']['multiple']) {
            $name .= '[]';
        }

        if (
            isset($options['null_value']) && $options['null_value']
            && isset(array_values($options['options'])[0])
            && ! is_array(array_values($options['options'])[0])
        ) {
            $nullValue = [];
            $nullValue[$options['null_label'] ?? 'None'] = null;
            $options['options'] = $nullValue + $options['options'];
        }

        if (
            isset(array_values($options['options'])[0])
            && is_array(array_values($options['options'])[0])
        ) {
            if (
                ! isset($options['customOptions']['group_option_key'])
                || ! isset($options['customOptions']['group_option_value'])
            ) {
                throw new Exception("It looks like you're using option groups, you need to then set: `group_option_key` and `group_option_value` as customOptions", 1);
            }

            if (isset($options['null_value']) && $options['null_value']) {
                $nullLabel = $options['null_label'] ?? 'None';
                $options['options'] = ['Universal' => [$nullLabel => null]] + $options['options'];
            }

            foreach ($options['options'] as $group => $groupOptions) {
                $label = ! empty($group) ? $group : 'Undefined';
                $selectOptions .= '<optgroup label="'.e($label, false).'">';
                foreach ($groupOptions as $key => $value) {
                    if (is_array($value)) {
                        $key = $value[$options['customOptions']['group_option_key']];
                        $value = $value[$options['customOptions']['group_option_value']];
                    }

                    $selectedValue = $this->getOptionSelectedValue($selected, $value, $groupOptions);
                    $selectOptions .= '<option value="'.e($value, false).'"'.$selectedValue.'>'.e($key, false).'</option>';
                }

                $selectOptions .= '</optgroup>';
            }
        } else {
            foreach ($options['options'] as $key => $value) {
                $selectedValue = $this->getOptionSelectedValue($selected, $value, $options);
                $selectOptions .= '<option value="'.e($value, false).'"'.$selectedValue.'>'.e($key, false).'</option>';
            }

            if (! empty($options['notice'])) {
                $selectOptions .= '<option value="" disabled>'.e($options['notice'], false).'</option>';
            }
        }

        $attributes = $this->attributeBuilder->render($options['attributes'], $name, $this->withLivewire, $this->livewireOnKeydown, $this->livewireOnChange);

        return '<select '.$attributes.' name="'.$name.'">'.$selectOptions.'</select>';
    }

    /**
     * Make a datalist.
     *
     * @param  string  $name
     * @param  mixed  $selected
     * @param  array  $options
     * @return string
     */
    public function makeDatalist($name, $selected, $options)
    {
        $selectOptions = '';

        foreach ($options['options'] as $value) {
            $selectOptions .= '<option value="'.e($value, false).'">';
        }

        $attributes = $this->attributeBuilder->render($options['attributes'], $name, $this->withLivewire, $this->livewireOnKeydown, $this->livewireOnChange);

        return '<input type="search" '.$attributes.' name="'.$name.'" list="'.$options['attributes']['id'].'-list"><datalist id="'.$options['attributes']['id'].'-list">'.$selectOptions.'</datalist>';
    }

    /**
     * Make a checkbox.
     *
     * @param  string  $name
     * @param  mixed  $value
     * @param  array  $options
     * @return string
     */
    public function makeCheckInput($name, $value, $options)
    {
        $customClasses = $options['attributes']['class'] ?? '';
        $customLabelClasses = $options['label_class'] ?? '';

        $options['attributes']['class'] = trim(config('forms.form.check-input-class', 'form-check-input').' '.$customClasses);

        if (str_contains($options['type'], '-inline')) {
            $options['check-inline'] = true;
        }

        if (! str_starts_with((string) config('forms.bootstrap-version'), '5') && $options['type'] === 'switch') {
            $options['attributes']['class'] = 'custom-control-input';
        }

        if (in_array($options['type'], ['radio', 'radio-inline'])) {
            $field = $this->makeRadio($name, $value, $options);
        } else {
            $field = $this->makeCheckbox($name, $value, $options);
        }

        $formClass = config('forms.form.check-class', 'form-check');

        if (isset($options['check-inline'])) {
            $formClass = config('forms.form.check-inline-class', 'form-check form-check-inline');
        }

        if ($options['type'] === 'switch') {
            $formClass = $formClass.' '.config('forms.form.check-switch-class', 'custom-switch');
        }

        $fieldWrapper = "<div class=\"{$formClass}\">";

        $label = $options['label'];

        if (! isset($options['label']) || $label === '') {
            $label = Str::title($name);
        }

        $label = str_replace('_', ' ', $label);

        if (str_contains($label, '[')) {
            $label = $this->getNestedFieldLabel($label)[0];
        }

        $labelClass = trim(config('forms.form.label-check-class', 'form-check-label').' '.$customLabelClasses);

        if (! str_starts_with((string) config('forms.bootstrap-version'), '5') && $options['type'] === 'switch') {
            $labelClass = 'custom-control-label';
        }

        $fieldLabel = "<label class=\"{$labelClass}\" for=\"{$options['attributes']['id']}\">{$label}</label>";

        return $fieldWrapper.$field.$fieldLabel.'</div>';
    }

    /**
     * Make a checkbox.
     *
     * @param  string  $name
     * @param  mixed  $value
     * @param  array  $options
     * @return string
     */
    public function makeCheckbox($name, $value, $options)
    {
        $checked = $this->isChecked($name, $value, $options);
        $attributes = $this->attributeBuilder->render($options['attributes'], $name, $this->withLivewire, $this->livewireOnKeydown, $this->livewireOnChange);

        return '<input '.$attributes.' type="checkbox" name="'.$name.'"'.$checked.'>';
    }

    /**
     * Make a radio.
     *
     * @param  string  $name
     * @param  mixed  $value
     * @param  array  $options
     * @return string
     */
    public function makeRadio($name, $value, $options)
    {
        $checked = $this->isChecked($name, $value, $options);
        $attributes = $this->attributeBuilder->render($options['attributes'], $name, $this->withLivewire, $this->livewireOnKeydown, $this->livewireOnChange);

        return '<input '.$attributes.' type="radio" name="'.$name.'"'.$checked.'>';
    }

    /**
     * Make a relationship input.
     *
     * @param  string  $name
     * @param  mixed  $value
     * @param  array  $options
     * @return string
     */
    public function makeRelationship($name, $value, $options)
    {
        $model = $options['model'];

        if (! is_object($model)) {
            $model = app()->make($options['model']);
        }

        $method = $options['model_options']['method'] ?? null;
        $labelColumn = $options['model_options']['label'] ?? 'name';
        $valueColumn = $options['model_options']['value'] ?? 'id';
        $limit = max(1, (int) ($options['model_options']['limit'] ?? config('forms.relationships.limit', 500)));
        $async = (bool) ($options['customOptions']['async'] ?? $options['async'] ?? false);

        // Resolve the selected value(s) first, so selected records can always be rendered.
        $value = $this->relationshipSelectedValues($value, $valueColumn);
        $selectedValues = $this->relationshipSelectedIds($options['attributes']['value'] ?? $value);

        $items = [];
        $selectedSource = null;
        $truncated = false;

        if ($async) {
            // Options are searched remotely: only render what is currently selected.
            $selectedSource = $model->newQuery();
        } elseif (is_null($method) && empty($options['options'])) {
            [$items, $truncated] = $this->boundRelationshipQuery($model->newQuery(), $model, $valueColumn, $labelColumn, $limit);
            $selectedSource = $model->newQuery();
        } elseif (! is_null($method)) {
            if ($method === 'all') {
                trigger_error(
                    'Grafite Forms: the relationship model method "all" is deprecated as it loads every record. '
                    .'Remove the method to use the bounded default query, set modelLimit(), or use an AsyncHasOne / AsyncHasMany field.',
                    E_USER_DEPRECATED
                );
            }

            $source = isset($options['model_options']['params'])
                ? $model->$method($options['model_options']['params'])
                : $model->$method();

            if ($this->isRelationshipQuery($source)) {
                $selectedSource = clone $source;
                [$items, $truncated] = $this->boundRelationshipQuery($source, $model, $valueColumn, $labelColumn, $limit);
            } else {
                // Collections / arrays from a custom method are used as given.
                $items = $source;
            }
        }

        if (isset($options['null_value']) && $options['null_value']) {
            $options['options'][$options['null_label']] = null;
        }

        foreach ($items as $item) {
            $options['options'][data_get($item, $labelColumn)] = data_get($item, $valueColumn);
        }

        // Records that are selected but fell outside the rendered set (truncated or async).
        if (($truncated || $async) && ! is_null($selectedSource) && ! empty($selectedValues)) {
            $rendered = array_map('strval', array_values($options['options'] ?? []));
            $missing = array_values(array_filter($selectedValues, function ($selectedValue) use ($rendered) {
                return ! in_array((string) $selectedValue, $rendered, true);
            }));

            if (! empty($missing)) {
                $selectedSource->whereIn($this->qualifyRelationshipColumn($selectedSource, $valueColumn), $missing);
                [$selectedItems] = $this->boundRelationshipQuery($selectedSource, $model, $valueColumn, $labelColumn, count($missing));

                foreach ($selectedItems as $item) {
                    $options['options'][data_get($item, $labelColumn)] = data_get($item, $valueColumn);
                }
            }
        }

        if ($truncated) {
            $this->warnRelationshipTruncated($name, $model, $limit);

            $options['notice'] = str_replace(
                ':limit',
                (string) $limit,
                config('forms.relationships.truncated_label', 'Showing first :limit results')
            );
        }

        $options['options'] = $options['options'] ?? [];

        return $this->makeSelect($name, $value, $options);
    }

    /**
     * Normalise a relationship value: a Collection becomes an array of
     * values and a Model becomes its value column.
     *
     * @param  mixed  $value
     * @param  string  $valueColumn
     * @return mixed
     */
    protected function relationshipSelectedValues($value, $valueColumn)
    {
        if ($value instanceof Model) {
            return $value->getAttribute($valueColumn);
        }

        if (is_object($value) && method_exists($value, 'toArray')) {
            $parsedValues = [];

            foreach ($value->toArray() as $valueItem) {
                $parsedValues[] = is_array($valueItem) || is_object($valueItem)
                    ? data_get($valueItem, $valueColumn)
                    : $valueItem;
            }

            return $parsedValues;
        }

        return $value;
    }

    /**
     * Get the selected values as a flat list of non-empty scalars.
     *
     * @param  mixed  $value
     * @return array
     */
    protected function relationshipSelectedIds($value)
    {
        if (is_object($value) && method_exists($value, 'toArray')) {
            $value = $value->toArray();
        }

        return array_values(array_filter((array) $value, function ($item) {
            return is_scalar($item) && $item !== '';
        }));
    }

    /**
     * Whether a relationship source is a query that can be bounded.
     *
     * @param  mixed  $source
     * @return bool
     */
    protected function isRelationshipQuery($source)
    {
        return $source instanceof EloquentBuilder
            || $source instanceof Relation
            || $source instanceof QueryBuilder;
    }

    /**
     * Run a relationship query selecting only the value and label columns
     * and at most $limit records. Returns [items, truncated].
     *
     * @param  EloquentBuilder|Relation|QueryBuilder  $query
     * @param  Model  $model
     * @param  string  $valueColumn
     * @param  string  $labelColumn
     * @param  int  $limit
     * @return array
     */
    protected function boundRelationshipQuery($query, $model, $valueColumn, $labelColumn, $limit)
    {
        if ($query instanceof Relation) {
            $query = $query->getQuery();
        }

        // Accessors need the full row to resolve, so only narrow the select for real columns.
        $usesAccessor = $model instanceof Model
            && ($model->hasAnyGetMutator($valueColumn) || $model->hasAnyGetMutator($labelColumn));

        if (! $usesAccessor) {
            $columns = array_unique([$valueColumn, $labelColumn]);
            $query->select(array_map(function ($column) use ($query) {
                return $this->qualifyRelationshipColumn($query, $column);
            }, $columns));
        }

        $items = $query->limit($limit + 1)->get();
        $truncated = $items->count() > $limit;

        return [$items->take($limit), $truncated];
    }

    /**
     * Qualify a column with the query's table name, when the query knows it.
     *
     * @param  EloquentBuilder|Relation|QueryBuilder  $query
     * @param  string  $column
     * @return string
     */
    protected function qualifyRelationshipColumn($query, $column)
    {
        if ($query instanceof Relation) {
            $query = $query->getQuery();
        }

        if ($query instanceof EloquentBuilder) {
            return $query->qualifyColumn($column);
        }

        return $column;
    }

    /**
     * Log, once per field and model, that a relationship field has been truncated.
     *
     * @param  string  $name
     * @param  object  $model
     * @param  int  $limit
     * @return void
     */
    protected function warnRelationshipTruncated($name, $model, $limit)
    {
        $key = get_class($model).'@'.$name;

        if (isset($this->truncatedRelationshipWarnings[$key])) {
            return;
        }

        $this->truncatedRelationshipWarnings[$key] = true;

        Log::warning('Grafite Forms: relationship field ['.$name.'] for ['.get_class($model).'] has more than '.$limit.' records, only the first '.$limit.' are rendered. Set modelLimit(), use a custom method or scope, or use an AsyncHasOne / AsyncHasMany field.');
    }

    /**
     * Check if a field is checked
     *
     * @param  mixed  $value
     * @param  array  $options
     * @return bool
     */
    public function isChecked($name, $value, $options)
    {
        if (is_null($value) && isset($options['attributes']['value'])) {
            $value = $options['attributes']['value'];
        }

        if (! $value) {
            return '';
        }

        if (isset($options['attributes']['value']) && $value === $options['attributes']['value']) {
            return ' checked';
        }

        if (Str::contains($name, $value)) {
            return ' checked';
        }

        if ($value === true || $value === 'on' || $value === 1) {
            return ' checked';
        }

        return '';
    }

    private function getNestedFieldLabel($label)
    {
        preg_match_all("/\[([^\]]*)\]/", $label, $matches);

        return $matches[1];
    }

    protected function getOptionSelectedValue($selected, $value, $options)
    {
        $selectedValue = '';

        if (
            isset($options['attributes']['multiple'])
            && (is_object($selected) || is_array($selected))
        ) {
            if (in_array($value, collect($selected)->toArray())) {
                $selectedValue = ' selected';
            }
        }

        if (
            ! isset($options['attributes']['multiple'])
            && is_array($selected)
        ) {
            if (in_array($value, $selected)) {
                $selectedValue = ' selected';
            }
        }

        if ($selected == $value) {
            $selectedValue = ' selected';
        }

        return $selectedValue;
    }

    /**
     * Transform the string to an Html serializable object
     *
     *
     * @return HtmlString
     */
    protected function toHtmlString($html)
    {
        return new HtmlString($html);
    }
}
