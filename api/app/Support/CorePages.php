<?php
/**
 * @file CorePages.php
 * @path app/Support/CorePages.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Read access to the switches of the optional core pages (config/core_pages.php) and
 *   what belongs to a switched-off page: its permissions, its page of the manual and its legal
 *   document.
 * @usage CorePages::enabled('calendar'), CorePages::allowsPermission('core-languages-view'),
 *   CorePages::allowsDocument('tos').
 * @note The keys of the pages of the administration are also the ids of the manual pages
 *   (resources/knowledge-base/structure.json).
 * @dependencies config/core_pages.php
 */

namespace App\Support;

final class CorePages
{
    /** @description Agenda and personal events of the administration. */
    public const CALENDAR = 'calendar';

    /** @description Overview of the installed applications. */
    public const APPS = 'apps';

    /** @description Central languages; switched off = only the built-in Czech exists. */
    public const LANGUAGES = 'languages';

    /** @description Cookie bar with its consents, cookie policy and Google Analytics. */
    public const COOKIES = 'cookies';

    /** @description Terms and conditions. */
    public const TERMS = 'terms';

    /** @description Slug of a legal document => its switch (the other documents always exist). */
    private const DOCUMENTS = ['cookies' => self::COOKIES, 'tos' => self::TERMS];

    /** @description Prefix of the permission keys of a page (the other pages need no permission). */
    private const PERMISSION_PREFIXES = [self::LANGUAGES => 'core-languages-'];

    /**
     * @description Whether the repository has an optional core page. A page without a switch is on.
     * @param string $page One of the constants.
     * @return bool
     */
    public static function enabled(string $page): bool
    {
        return (bool) config("core_pages.{$page}", true);
    }

    /**
     * @description Whether a page of the manual may be shown (not the one of a switched-off page).
     * @param string $id Id of the manual page.
     * @return bool
     */
    public static function allowsManualPage(string $id): bool
    {
        return !in_array($id, [self::CALENDAR, self::APPS, self::LANGUAGES], true) || self::enabled($id);
    }

    /**
     * @description Whether a legal document exists (not one of a switched-off page).
     * @param string $slug Slug of the document type ('gdpr' | 'tos' | 'cookies').
     * @return bool
     */
    public static function allowsDocument(string $slug): bool
    {
        return !isset(self::DOCUMENTS[$slug]) || self::enabled(self::DOCUMENTS[$slug]);
    }

    /**
     * @description Whether a permission key is offered to the roles (not one of a switched-off page).
     *   The key itself may stay in the database (a migration adds it) - its endpoints answer 404.
     * @param string $key Permission key.
     * @return bool
     */
    public static function allowsPermission(string $key): bool
    {
        foreach (self::PERMISSION_PREFIXES as $page => $prefix) {
            if (str_starts_with($key, $prefix) && !self::enabled($page)) {
                return false;
            }
        }

        return true;
    }
}
