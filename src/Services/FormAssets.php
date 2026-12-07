<?php

namespace Grafite\Forms\Services;

use MatthiasMullie\Minify\CSS;
use MatthiasMullie\Minify\JS;

class FormAssets
{
    public $stylesheets = [];

    public $scripts = [];

    public $styles = [];

    public $js = [];

    public $fields = [];

    /**
     * Cached raw contents of the bundled JavaScript files, keyed by
     * filename. The files never change at runtime, so each one is
     * only read from disk once.
     *
     * @var array<string, string>
     */
    protected static $bundledJavaScript = [];

    /**
     * Cache of minified output keyed by a hash of the raw source.
     * Minification is CPU-heavy and the input is identical across
     * renders, so the same source is only minified once per request.
     * Held on the (request-scoped) instance so it is discarded with it
     * rather than growing for the life of a long-running worker.
     *
     * @var array<string, string>
     */
    protected $minifyCache = [];

    public function __construct()
    {
        // Nothing here
    }

    /**
     * Render the form assets
     *
     * @return string
     */
    public function render($type = 'all', $nonce = false)
    {
        $output = '';

        $output .= $this->compileStyles($type, $nonce);
        $output .= $this->compileScripts($type, $nonce);

        return $output;
    }

    /**
     * Add field stylesheets to a form
     *
     * @param  array  $stylesheets
     * @return self
     */
    public function addStylesheets($stylesheets)
    {
        foreach ($stylesheets as $sheet) {
            $this->stylesheets[] = '<link href="'.$sheet.'" rel="stylesheet">';
        }

        return $this;
    }

    /**
     * Add field scripts to a form
     *
     * @param  array  $scripts
     * @return self
     */
    public function addScripts($scripts)
    {
        foreach ($scripts as $script) {
            $this->scripts[] = '<script src="'.$script.'"></script>';
        }

        return $this;
    }

    /**
     * Add field Styles code to a form
     *
     * @param  string  $styles
     * @return self
     */
    public function addStyles($styles)
    {
        if (! is_null($styles)) {
            $this->styles[] = $styles;
        }

        return $this;
    }

    /**
     * Add field JS code to a form
     *
     * @param  string  $js
     * @return self
     */
    public function addJs($js)
    {
        if (! is_null($js)) {
            $this->js[] = $js;
        }

        return $this;
    }

    /**
     * Get the raw contents of a bundled JavaScript file, reading it
     * from disk only the first time it is requested.
     *
     * @param  string  $file
     * @return string
     */
    public static function bundledJavaScript($file)
    {
        if (! isset(static::$bundledJavaScript[$file])) {
            static::$bundledJavaScript[$file] = file_get_contents(__DIR__.'/../JavaScript/'.$file);
        }

        return static::$bundledJavaScript[$file];
    }

    /**
     * Minify a source string, memoizing the result by content hash so
     * identical source is only run through the minifier once per request.
     *
     * @param  string  $type
     * @param  string  $source
     * @return string
     */
    protected function cachedMinify($type, $source, callable $minifier)
    {
        $key = $type.':'.md5($source);

        if (! isset($this->minifyCache[$key])) {
            $this->minifyCache[$key] = $minifier($source);
        }

        return $this->minifyCache[$key];
    }

    protected function compileStyles($type, $nonce)
    {
        $nonce = $nonce ? ' nonce="'.$nonce.'"' : '';
        $output = '';

        if (in_array($type, ['all', 'styles'])) {
            $output .= collect($this->stylesheets)->unique()->implode("\n");
            $styles = collect($this->styles)->unique()->implode("\n");

            if (app()->environment('production')) {
                $styles = $this->cachedMinify('css', $styles, function ($source) {
                    return (new CSS)->add($source)->minify();
                });
            }

            $output .= "<style {$nonce}>\n{$styles}\n</style>\n";
        }

        return $output;
    }

    protected function compileScripts($type, $nonce = false)
    {
        $nonce = $nonce ? ' nonce="'.$nonce.'"' : '';
        $output = '';

        if (in_array($type, ['all', 'scripts'])) {
            $output .= collect($this->scripts)->unique()->implode("\n");

            $js = collect($this->js)->push(static::bundledJavaScript('core.js'))->unique()->implode("\n;");

            if (app()->environment('production')) {
                $js = $this->cachedMinify('js', $js, function ($source) {
                    return (new JS)->add($source)->minify();
                });
            }

            $function = "window.FormsJS = () => { {$js} };";

            $output .= "<!-- Form Scripts --><script type=\"module\" {$nonce}>\n{$function}\n window.FormsJS();\n</script>\n";
        }

        return $output;
    }
}
