<?php
/**
 * @file PlainText.php
 * @path app/Apps/Web/Support/PlainText.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Plain texts of one language of the content of the website (the price list, the references):
 *   cleaning and the rule that something is written.
 * @dependencies I18nText (the same cleaning as of the texts per language).
 */

namespace App\Apps\Web\Support;

use App\Support\I18n\I18nText;
use Closure;

final class PlainText
{
    /**
     * @description Removes the tags and collapses the spaces.
     * @param mixed $value Text of the request.
     * @param int $max Maximum characters.
     * @param bool $multiline Keep the line breaks.
     * @return string '' for nothing.
     */
    public static function clean(mixed $value, int $max, bool $multiline = false): string
    {
        return I18nText::clean(['cz' => $value], $max, $multiline)['cz'] ?? '';
    }

    /**
     * @description Rule: something is left of the text after the cleaning (a tag alone is no text).
     * @return Closure
     */
    public static function written(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (self::clean($value, PHP_INT_MAX) === '') {
                $fail('validation.required')->translate();
            }
        };
    }
}
