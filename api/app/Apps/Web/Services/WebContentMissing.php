<?php

/**
 * @file WebContentMissing.php
 * @path app/Apps/Web/Services/WebContentMissing.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Content of the website stored in the database whose text is missing in an active
 * language - per tab of the admin page Texty webu (FAQ). Feeds the orange attention numbers of WebNotificationSource and of the page tabs.
 * @note A record is missing a text when
 * one of its texts is written in at least one language but empty in an active language - an
 * optional text nobody wrote counts nothing. Inactive languages are not counted.
 * @dependencies TranslationController::activeLanguageCodes(), the Web content models.
 */

namespace App\Apps\Web\Services;

use App\Apps\Web\Models\WebFaqCategory;
use App\Apps\Web\Models\WebFaqItem;
use App\Http\Controllers\Api\TranslationController;
use Illuminate\Database\Eloquent\Builder;

final class WebContentMissing
{
    /** @description Translation module of the website (its languages). */
    private const MODULE = 'web';

    /**
     * @description Records missing a text in an active language (or in the given languages), per
     *   tab of the content.
     * @param array<int, string>|null $codes Languages to check; null = the active ones.
     * @return array{faq: int}
     */
    public static function counts(?array $codes = null): array
    {
        $languages = array_values(array_unique(array_map('strtolower', $codes ?? TranslationController::activeLanguageCodes(self::MODULE))));

        return [
            'faq' => self::count(WebFaqCategory::query(), ['name_i18n'], $languages)
                + self::count(WebFaqItem::query(), ['question_i18n', 'answer_i18n'], $languages),
        ];
    }

    /**
     * @description Records missing a text per tab and per given language (the switched off
     *   languages being prepared - the grey dot) - only the languages that miss something.
     * @param string[] $codes Language codes.
     * @return array<string, array<string, int>> Tab => (language => records), every tab present.
     */
    public static function byLanguage(array $codes): array
    {
        $result = ['faq' => []];
        foreach (array_unique(array_map('strtolower', $codes)) as $code) {
            foreach (self::counts([$code]) as $tab => $count) {
                if ($count > 0) {
                    $result[$tab][$code] = $count;
                }
            }
        }

        return $result;
    }

    /**
     * @description Records of the query missing a text in one of the languages.
     * @param Builder $query Records the visitors can see.
     * @param array<int, string> $fields Text columns (`{ lang: text }`).
     * @param array<int, string> $languages Active language codes (lower case).
     * @return int
     */
    private static function count(Builder $query, array $fields, array $languages): int
    {
        if ($languages === []) {
            return 0;
        }

        return $query->get(['id', ...$fields])
            ->filter(fn ($record) => self::missesText($record, $fields, $languages))
            ->count();
    }

    /**
     * @description Whether a text written in some language is empty in one of the active ones.
     * @param object $record Record with the text columns cast to arrays.
     * @param array<int, string> $fields Text columns.
     * @param array<int, string> $languages Active language codes (lower case).
     * @return bool
     */
    private static function missesText(object $record, array $fields, array $languages): bool
    {
        foreach ($fields as $field) {
            $texts = array_change_key_case(is_array($record->{$field}) ? $record->{$field} : [], CASE_LOWER);
            $written = array_filter($texts, fn ($text) => is_string($text) && trim($text) !== '');
            if ($written === []) {
                continue;
            }
            foreach ($languages as $language) {
                if (!isset($written[$language])) {
                    return true;
                }
            }
        }

        return false;
    }
}
