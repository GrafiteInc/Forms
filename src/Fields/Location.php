<?php

namespace Grafite\Forms\Fields;

class Location extends Field
{
    protected static function fieldOptions()
    {
        return [
            'button_label',
            'button_classes',
            'precision',
            'high_accuracy',
            'timeout',
            'maximum_age',
        ];
    }

    protected static function getType()
    {
        return 'text';
    }

    protected static function getOptions()
    {
        return [
            'placeholder' => 'latitude,longitude',
        ];
    }

    protected static function getFactory()
    {
        return "latitude.','.\$faker->longitude";
    }

    public static function getTemplate($options)
    {
        $label = e($options['button_label'] ?? 'Use my location');
        $classes = e($options['button_classes'] ?? 'btn btn-outline-primary');

        return <<<HTML
<div class="{rowClass}">
    <label for="{id}" class="{labelClass}">{name}</label>
    <div class="{fieldClass}">
        <div class="input-group">
            {field}
            <button type="button" id="Location_{id}_Button" class="{$classes}">{$label}</button>
        </div>
        <div class="forms-location-error" id="Location_{id}_Error" role="alert" hidden></div>
        {errors}
    </div>
</div>
HTML;
    }

    public static function styles($id, $options)
    {
        return <<<'CSS'
.forms-location-error {
    margin-top: 0.5rem;
    color: var(--bs-danger, #dc3545);
    font-size: 0.875rem;
}
CSS;
    }

    public static function onLoadJs($id, $options)
    {
        return '_formsjs_locationField';
    }

    public static function onLoadJsData($id, $options)
    {
        return json_encode([
            'precision' => (int) ($options['precision'] ?? 6),
            'enableHighAccuracy' => (bool) ($options['high_accuracy'] ?? false),
            'timeout' => (int) ($options['timeout'] ?? 10000),
            'maximumAge' => (int) ($options['maximum_age'] ?? 0),
        ]);
    }

    public static function js($id, $options)
    {
        return <<<'JS'
        window._formsjs_locationField = function (element) {
            if (element.getAttribute('data-formsjs-rendered')) {
                return;
            }

            let _id = element.getAttribute('id');
            let _button = document.getElementById('Location_' + _id + '_Button');
            let _error = document.getElementById('Location_' + _id + '_Error');

            if (! _button) {
                return;
            }

            let _config = JSON.parse(element.getAttribute('data-formsjs-onload-data') || '{}');
            let _precision = typeof _config.precision === 'number' ? _config.precision : 6;

            let _showError = function (_message) {
                if (_error) {
                    _error.textContent = _message;
                    _error.hidden = false;
                }
            };

            let _clearError = function () {
                if (_error) {
                    _error.textContent = '';
                    _error.hidden = true;
                }
            };

            let _ready = function () {
                _button.disabled = false;
                _button.removeAttribute('aria-busy');
            };

            if (element.disabled || element.readOnly) {
                _button.disabled = true;

                return;
            }

            if (window.isSecureContext === false) {
                _button.disabled = true;
                _showError('Location is only available over a secure (HTTPS) connection.');

                return;
            }

            if (! navigator.geolocation) {
                _button.disabled = true;
                _showError('This browser does not support geolocation.');

                return;
            }

            let _messageFor = function (_err) {
                switch (_err && _err.code) {
                    case 1:
                        return 'Location access was denied.';
                    case 2:
                        return 'Your location is unavailable.';
                    case 3:
                        return 'The request for your location timed out.';
                    default:
                        return 'An unknown error occurred while finding your location.';
                }
            };

            _button.addEventListener('click', function () {
                _button.disabled = true;
                _button.setAttribute('aria-busy', 'true');
                _clearError();

                navigator.geolocation.getCurrentPosition(function (_position) {
                    element.value = _position.coords.latitude.toFixed(_precision)
                        + ',' + _position.coords.longitude.toFixed(_precision);
                    element.dispatchEvent(new Event('change', { bubbles: true }));
                    _ready();
                }, function (_err) {
                    _showError(_messageFor(_err));
                    _ready();
                }, {
                    enableHighAccuracy: _config.enableHighAccuracy === true,
                    timeout: _config.timeout || 10000,
                    maximumAge: _config.maximumAge || 0,
                });
            });
        }
JS;
    }
}
