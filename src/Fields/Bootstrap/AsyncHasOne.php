<?php

namespace Grafite\Forms\Fields\Bootstrap;

use Grafite\Forms\Traits\IsAsyncRelationship;

/**
 * A TomSelect relationship select that renders only the selected record and
 * loads the rest remotely. Use it when the related table is too large to
 * embed in the page. See IsAsyncRelationship for the options.
 */
class AsyncHasOne extends HasOne
{
    use IsAsyncRelationship;

    public static function onLoadJs($id, $options)
    {
        return '_formsjs_bootstrapAsyncRelationshipField';
    }

    public static function onLoadJsData($id, $options)
    {
        return json_encode(static::asyncRelationshipData($options));
    }

    public static function js($id, $options)
    {
        return <<<'JS'
        window._formsjs_bootstrapAsyncRelationshipField = function (element) {
            if (! element.getAttribute('data-formsjs-rendered')) {
                let _id = element.getAttribute('id');
                let _config = JSON.parse(element.getAttribute('data-formsjs-onload-data'));

                let _settings = {
                    valueField: 'value',
                    labelField: 'label',
                    searchField: ['label'],
                    placeholder: _config.placeholder,
                    shouldLoad: function (query) {
                        return query.length >= _config.minChars;
                    },
                    load: function (query, callback) {
                        let _url = new URL(_config.url, window.location.origin);
                        _url.searchParams.set(_config.searchParam, query);

                        fetch(_url.toString(), {
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        })
                            .then(function (response) { return response.json(); })
                            .then(function (results) { callback(results); })
                            .catch(function () { callback(); });
                    },
                };

                if (element.getAttribute('data-formsjs-onchange')) {
                    _settings['onChange'] = function (value) {
                        element.closest('form').submit();
                    }
                }

                let _tomSelect = new TomSelect(element, _settings);

                if (window._tomSelect === undefined) {
                    window._tomSelect = {};
                }

                window._tomSelect[_id] = _tomSelect;
            }
        }
JS;
    }
}
