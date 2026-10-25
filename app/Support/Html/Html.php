<?php

namespace App\Support\Html;

use Spatie\Html\Html as SpatieHtml;

/**
 * spatie/laravel-html, adjusted so the views render the same markup as they did
 * with laravelcollective/html (removed in the Laravel 11 upgrade):
 *
 * - fields get no automatic id="<name>": an id is only rendered when the view
 *   passes one, so no new ids can collide with existing elements or scripts;
 * - a textarea keeps the old default size (cols="50" rows="10");
 * - forms keep accept-charset="UTF-8";
 * - textarea content is escaped (spatie would insert it as raw HTML).
 *
 * Values, old() precedence, attribute escaping and the CSRF token come from spatie.
 */
class Html extends SpatieHtml
{
    // modelForm() builds on form(), so model forms get the attribute too.
    public function form($method = 'POST', $action = null)
    {
        return parent::form($method, $action)->attribute('accept-charset', 'UTF-8');
    }

    public function input($type = null, $name = null, $value = null)
    {
        return parent::input($type, $name, $value)->forgetAttribute('id');
    }

    public function select($name = null, $options = [], $value = null)
    {
        return parent::select($name, $options, $value)->forgetAttribute('id');
    }

    public function textarea($name = null, $value = null)
    {
        // spatie's Textarea::value() inserts the value as raw HTML, so a stored
        // "</textarea><script>" would run. Set it as escaped text, as before.
        return parent::textarea($name, $value)
            ->forgetAttribute('id')
            ->attribute('cols', '50')
            ->attribute('rows', '10')
            ->text((string) $this->old($name, $value));
    }

    public function file($name = null)
    {
        return parent::file($name)->forgetAttribute('id');
    }
}
