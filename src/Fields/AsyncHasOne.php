<?php

namespace Grafite\Forms\Fields;

use Grafite\Forms\Traits\IsAsyncRelationship;

/**
 * A relationship select that renders only the selected record and searches
 * the rest remotely with Choices.js. Use it when the related table is too
 * large to embed in the page. See IsAsyncRelationship for the options.
 */
class AsyncHasOne extends HasOne
{
    use IsAsyncRelationship;

    public static function stylesheets($options)
    {
        return [
            '//cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css',
        ];
    }

    public static function scripts($options)
    {
        return [
            '//cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js',
        ];
    }

    public static function onLoadJs($id, $options)
    {
        return '_formsjs_asyncRelationshipField';
    }

    public static function onLoadJsData($id, $options)
    {
        return json_encode(array_merge(static::asyncRelationshipData($options), [
            'removeItemButton' => $options['removeItemButton'] ?? true,
        ]));
    }

    public static function js($id, $options)
    {
        return <<<'JS'
        window._formsjs_asyncRelationshipField = function (element) {
            if (! element.getAttribute('data-formsjs-rendered')) {
                let _config = JSON.parse(element.getAttribute('data-formsjs-onload-data'));
                let _timer = null;
                let _choices = new Choices(element, {
                    removeItemButton: _config.removeItemButton,
                    searchEnabled: true,
                    searchChoices: false,
                    shouldSort: false,
                    searchPlaceholderValue: _config.placeholder,
                });

                element.addEventListener('search', function (event) {
                    let _term = event.detail.value || '';

                    clearTimeout(_timer);

                    if (_term.length < _config.minChars) {
                        return;
                    }

                    _timer = setTimeout(function () {
                        let _url = new URL(_config.url, window.location.origin);
                        _url.searchParams.set(_config.searchParam, _term);

                        fetch(_url.toString(), {
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        })
                            .then(function (response) { return response.json(); })
                            .then(function (results) { _choices.setChoices(results, 'value', 'label', true); })
                            .catch(function () {});
                    }, 250);
                });
            }
        }
JS;
    }
}
