<?php

/**
 * @file WebDashboardTest.php
 * @path api/tests/Apps/Web/Feature/WebDashboardTest.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Feature tests of the dashboard of the web (WebDashboardSource through the shared
 *   endpoints core/dashboard/trends|attention, module=web): the metrics of the
 *   log, their counts by day, the permissions (every metric / item needs its
 *   page, the whole answer the permission of the dashboard page) and the attention items.
 * @dependencies
 * - Tests\TestCase; the clock frozen at 2026-12-07 10:00 UTC.
 */

namespace Tests\Apps\Web\Feature;

use App\Apps\Web\Models\WebLog;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * @description GET /api/core/dashboard/trends?module=web, GET /api/core/dashboard/attention?module=web.
 */
class WebDashboardTest extends TestCase
{
    /** @description Permissions of a manager of the web who sees the whole dashboard. */
    private const MANAGER = ['view-web', 'web-view-dashboard', 'web-view-web-logs'];

    /**
     * @description Freezes the clock.
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-07 10:00:00');
    }

    /**
     * @description Unfreezes the clock.
     * @return void
     */
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @description One row of the web log at a moment.
     * @param string $type Event type.
     * @param string $at Moment (UTC).
     * @param string $module Area of the row.
     * @return void
     */
    private function logRow(string $type, string $at, string $module = 'WebFaq'): void
    {
        WebLog::query()->insert(['origin' => '10.0.0.1', 'event_type' => $type, 'module' => $module, 'description' => "{$type} row", 'created_at' => $at]);
    }

    /**
     * @description The metrics of the web with their counts by day; they offer the areas of their own
     *   rows.
     * @input A manager; log rows: update (WebFaq) 5. 12. and 20. 10. (previous period), create
     *   (WebSiteSetting) 4. 12., error 3. 12.; range 1m, UTC.
     * @output changes, log_entries, errors (operation); changes current_sum 2 / previous_sum 1 with
     *   the areas [WebFaq, WebSiteSetting], unit count; errors 1, up_bad.
     */
    public function test_metrics_of_the_web(): void
    {
        $this->signIn($this->userWith(self::MANAGER));
        $this->logRow('update', '2026-12-05 12:00:00');
        $this->logRow('update', '2026-10-20 12:00:00');
        $this->logRow('create', '2026-12-04 12:00:00', 'WebSiteSetting');
        $this->logRow('error', '2026-12-03 12:00:00', 'Application');

        $data = $this->getJson('/api/core/dashboard/trends?module=web&range=1m', ['X-Timezone' => 'UTC'])->assertOk()->json('data');
        $metrics = collect($data['metrics'])->keyBy('key');

        $this->assertSame(['changes', 'log_entries', 'errors'], array_column($data['metrics'], 'key'));
        $this->assertSame(['operation', 'operation', 'operation'], array_column($data['metrics'], 'group'));
        $this->assertSame([2, 1, 'count', null], [$metrics['changes']['current_sum'], $metrics['changes']['previous_sum'], $metrics['changes']['unit'], $metrics['changes']['currency']]);
        $this->assertSame(['WebFaq', 'WebSiteSetting'], $metrics['changes']['filter']['options']);
        $this->assertSame([3, 'log_module'], [$metrics['log_entries']['current_sum'], $metrics['log_entries']['filter']['key']]);
        $this->assertSame([1, 'up_bad'], [$metrics['errors']['current_sum'], $metrics['errors']['tone']]);
    }

    /**
     * @description Every metric needs the page it comes from; without the permission of the
     *   dashboard page (or of the tab) the web answers nothing at all.
     * @input Accounts: tab + dashboard without the log; tab + log without the dashboard; dashboard +
     *   log without the tab.
     * @output nothing ×3 (metrics and attention).
     */
    public function test_permissions(): void
    {
        $this->signIn($this->userWith(['view-web', 'web-view-dashboard']));
        $this->getJson('/api/core/dashboard/trends?module=web')->assertOk()->assertJsonPath('data.metrics', []);

        $this->signIn($this->userWith(['view-web', 'web-view-web-logs']));
        $this->getJson('/api/core/dashboard/trends?module=web')->assertOk()->assertJsonPath('data.metrics', []);
        $this->getJson('/api/core/dashboard/attention?module=web')->assertOk()->assertJsonPath('data.items', []);

        $this->signIn($this->userWith(['web-view-dashboard', 'web-view-web-logs']));
        $this->getJson('/api/core/dashboard/trends?module=web')->assertOk()->assertJsonPath('data.metrics', []);
    }

    /**
     * @description Attention of the web: errors of the log of the last 24 hours (an older one does not
     *   count); texts missing in a language for an editor of the texts.
     * @input A manager; an error 2 hours ago and one 2 days ago; then an editor and a FAQ category
     *   without the text of an active language.
     * @output errors_recent 1 (danger, the errors of the log); the editor has texts_missing (info,
     *   Texty webu).
     */
    public function test_attention(): void
    {
        $this->signIn($this->userWith(self::MANAGER));
        $this->getJson('/api/core/dashboard/attention?module=web')->assertOk()->assertJsonPath('data.items', []);

        $this->logRow('error', now()->subHours(2)->toDateTimeString());
        $this->logRow('error', now()->subDays(2)->toDateTimeString());

        $items = collect($this->getJson('/api/core/dashboard/attention?module=web')->assertOk()->json('data.items'))->keyBy('key');
        $this->assertSame(['errors_recent'], $items->keys()->all());
        $this->assertSame([1, 'danger', '/admin/web/logs?preset=errors'], [$items['errors_recent']['count'], $items['errors_recent']['severity'], $items['errors_recent']['link']]);

        $this->signIn($this->userWith([...self::MANAGER, 'web-edit-website-update']));
        \App\Apps\Web\Models\WebFaqCategory::create(['name_i18n' => ['xx' => 'Only another language'], 'sort_order' => 1]);
        $texts = collect($this->getJson('/api/core/dashboard/attention?module=web')->assertOk()->json('data.items'))->keyBy('key')['texts_missing'];
        $this->assertSame(['info', '/admin/web/edit-website'], [$texts['severity'], $texts['link']]);
    }
}
