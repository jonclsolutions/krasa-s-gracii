<?php

/**
 * @file EmailText.php
 * @path api/app/Support/Mail/EmailText.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Sentences of the system e-mails with highlighted values (an e-mail address, a time):
 *   the sentence in the language of the installation (lang/<locale>.json) with each value in bold.
 * @usage `{{ EmailText::rich('Time: :time', ['time' => $time]) }}` in a template of resources/views/emails;
 *   a sentence without a highlighted value is a plain `{{ __('…') }}`.
 * @dependencies lang/<locale>.json (the English sentence is the key), config app.locale
 * @note Safe to print: the sentence and every value are escaped here, only the `<strong>` is HTML.
 */

namespace App\Support\Mail;

use Illuminate\Support\HtmlString;

final class EmailText
{
    /**
     * @description Translated sentence with its values in bold.
     * @param string $sentence English sentence with placeholders `:name`.
     * @param array<string, string|int> $values Values by the name of their placeholder.
     * @return HtmlString Escaped HTML.
     */
    public static function rich(string $sentence, array $values): HtmlString
    {
        $bold = [];
        foreach ($values as $name => $value) {
            $bold[":{$name}"] = '<strong style="color:#222222;">' . e($value) . '</strong>';
        }

        return new HtmlString(strtr(e(__($sentence)), $bold));
    }
}
