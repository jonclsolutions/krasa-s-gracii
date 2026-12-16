<?php
/**
 * @file WebNotificationSource.php
 * @path app/Apps/Web/Services/WebNotificationSource.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Notifications of the website: texts missing in the active languages of the website
 * texts (web_texts_missing), of the page titles (web_page_titles_missing) and of the FAQ
 * (web_faq_missing) - attention, orange, for the admins who may edit them; the page tabs show them
 * too. Each also carries `preparing`: the same in the switched off languages (a grey dot - the
 * language is being prepared, visitors do not see it). Registered in WebApp::notificationSources().
 * @dependencies MissingTranslations, MissingPageTitles, WebContentMissing, TranslationController,
 *   NotificationContext
 */

namespace App\Apps\Web\Services;

use App\Http\Controllers\Api\TranslationController;
use App\Services\Notifications\NotificationContext;
use App\Services\Notifications\NotificationSource;
use App\Support\I18n\MissingTranslations;
use App\Support\I18n\MissingPageTitles;

final class WebNotificationSource implements NotificationSource
{
    /** @description Attention kind of every content tab of Texty webu (WebContentMissing). */
    public const CONTENT_KINDS = [
        'faq' => 'web_faq_missing',
    ];

    /** @description See NotificationSource::kinds(). */
    public function kinds(NotificationContext $context): array
    {
        $kinds = [];
        if ($context->can('web-edit-website-update')) {
            $inactive = TranslationController::inactiveLanguageCodes('web');
            $missing = MissingTranslations::byLanguage('web');
            $kinds[] = $context->attention('web_texts_missing', '/admin/web/edit-website', array_sum($missing), $missing,
                MissingTranslations::byLanguage('web', $inactive));
            $titles = MissingPageTitles::byLanguage('web');
            $kinds[] = $context->attention('web_page_titles_missing', '/admin/web/edit-website', array_sum($titles), $titles,
                MissingPageTitles::byLanguage('web', $inactive));
            $preparing = WebContentMissing::byLanguage($inactive);
            foreach (WebContentMissing::counts() as $tab => $count) {
                $kinds[] = $context->attention(self::CONTENT_KINDS[$tab], '/admin/web/edit-website', $count, [], $preparing[$tab]);
            }
        }

        return $kinds;
    }
}
