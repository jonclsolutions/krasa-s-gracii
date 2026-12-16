<?php
/**
 * @file WebDashboardSource.php
 * @path app/Apps/Web/Services/WebDashboardSource.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Dashboard of the public web (admin: web/dashboard, shared endpoints
 *   core/dashboard/trends|attention with module=web).
 *   Metrics over time (the nodes and the chart): changes of the content, the rows of the web log
 *   and its errors (AppLogMetrics, with the filter of the area of the log).
 *   Attention: texts of the web missing in an active
 *   language (the same counts as the notifications) and errors of the web log of the last day.
 *   Every part only with the view permission of its page (DashboardContext::can).
 * @dependencies DashboardContext, AppLogMetrics, WebLog,
 *   MissingTranslations, MissingPageTitles, WebContentMissing.
 */

namespace App\Apps\Web\Services;

use App\Apps\Web\Models\WebLog;
use App\Services\Dashboard\AppLogMetrics;
use App\Services\Dashboard\DashboardContext;
use App\Services\Dashboard\DashboardSource;
use App\Support\I18n\MissingPageTitles;
use App\Support\I18n\MissingTranslations;

final class WebDashboardSource implements DashboardSource
{
    /** @description View permission of the web log. */
    public const LOGS_PERMISSION = 'web-view-web-logs';

    /** @description Admin page of the web log. */
    public const LOGS_PAGE = '/admin/web/logs';

    /** @description See DashboardSource::trends(). */
    public function trends(DashboardContext $dashboard): array
    {
        return AppLogMetrics::trends($dashboard, WebLog::class, self::LOGS_PERMISSION);
    }

    /** @description See DashboardSource::attention(). */
    public function attention(DashboardContext $dashboard): array
    {
        $items = [];
        if ($dashboard->can('web-edit-website-update')) {
            $missing = array_sum(MissingTranslations::byLanguage('web')) + array_sum(MissingPageTitles::byLanguage('web'))
                + array_sum(WebContentMissing::counts());
            $items[] = $dashboard->attention('texts_missing', $missing, '/admin/web/edit-website', 'info');
        }
        $items[] = AppLogMetrics::recentErrors($dashboard, WebLog::class, self::LOGS_PERMISSION, self::LOGS_PAGE);

        return $items;
    }
}
