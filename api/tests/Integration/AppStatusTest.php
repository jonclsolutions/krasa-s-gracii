<?php

/**
 * @file AppStatusTest.php
 * @path api/tests/Integration/AppStatusTest.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Integration tests of the status overview of the applications
 *   (CoreAppStatusController, AppManifest::availability() of the web and of a test
 *   application): which applications the user gets, online / maintenance, the diagnosis from the audit
 *   logs (activity, errors in the last hour / 24 hours) and the health derived from it, the
 *   errors preset of the log lists and the indexes of the logs.
 * @dependencies
 * - Tests\TestCase (InteractsWithAccounts); the settings / log models of the three applications.
 */

namespace Tests\Integration;

use App\Apps\Web\Models\WebLog;
use App\Apps\Web\Models\WebSiteSetting;
use App\Apps\Web\WebApp;
use App\Models\Core\CoreLog;
use App\Support\Apps\AppManifest;
use App\Support\Database\AuditLogSchema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Apps\SecondTestApp;
use Tests\TestCase;

/**
 * @description GET /api/core/apps/status.
 */
class AppStatusTest extends TestCase
{
    /**
     * @description Writes a row of an audit log.
     * @param class-string $model Log model.
     * @param string $eventType Event type.
     * @param string|null $at Time of the row (default now).
     * @return void
     */
    private function logRow(string $model, string $eventType, ?string $at = null): void
    {
        $model::query()->insert([
            'created_at' => $at ?? now(), 'origin' => 'admin', 'event_type' => $eventType, 'module' => 'Test',
            'description' => 'test', 'user_plain' => 'test',
        ]);
    }

    /**
     * @description The endpoint needs a signed-in user; a user gets only the applications of his
     *   tab permissions, the sysadmin all of them in the registry order.
     * @input Guest; user with view-web; sysadmin.
     * @output 401; ['web']; every switched-on application of the registry in its order.
     */
    public function test_applications_of_the_user(): void
    {
        $this->getJson('/api/core/apps/status')->assertStatus(401);

        $this->signIn($this->userWith(['view-web']));
        $this->assertSame(['web'], array_column($this->getJson('/api/core/apps/status')->assertOk()->json('data'), 'id'));

        $this->signIn($this->sysadmin());
        $this->assertSame(array_keys(\App\Support\Apps\AppRegistry::apps()), array_column($this->getJson('/api/core/apps/status')->json('data'), 'id'));
    }

    /**
     * @description Health: online without errors = ok (no settings row = online); maintenance =
     *   offline with its text; an error in the last hour = warning; an error of earlier today only
     *   counts in errors_24h (a fixed problem does not stay amber), one 3 days old only shows as
     *   the last error; the diagnosis counts the log rows of the last 24 hours and reports no
     *   response time (it measured the log reads, not the application).
     * @input Web: 2 rows now (1 error); the second application off with a text; then the web with 1
     *   row, an error 5 hours ago and one 3 days ago.
     * @output web warning, activity 2, errors_1h 1, errors_24h 1; second offline, active false, its
     *   text; then web ok, activity 2, errors_1h 0, errors_24h 1, last_error_at set; no response_ms.
     */
    public function test_health_and_diagnostics(): void
    {
        config(['apps.apps' => [WebApp::class, SecondTestApp::class], 'apps.enabled' => []]);
        SecondTestApp::$active = false;
        $this->beforeApplicationDestroyed(function () {
            SecondTestApp::$active = true;
        });
        $this->signIn($this->sysadmin());
        WebSiteSetting::create(['is_web_active' => true]);
        $this->logRow(WebLog::class, 'create');
        $this->logRow(WebLog::class, 'error');
        $apps = fn () => collect($this->getJson('/api/core/apps/status')->assertOk()->json('data'))->keyBy('id');

        $web = $apps()['web'];
        $this->assertSame(['warning', true, 2, 1, 1], [$web['health'], $web['active'], $web['diagnostics']['activity_24h'], $web['diagnostics']['errors_1h'], $web['diagnostics']['errors_24h']]);
        $this->assertArrayNotHasKey('response_ms', $web['diagnostics']);
        $second = $apps()['second'];
        $this->assertSame(['offline', false, 'Moving'], [$second['health'], $second['active'], $second['maintenance_message']]);

        WebLog::query()->delete();
        $this->logRow(WebLog::class, 'update');
        $this->logRow(WebLog::class, 'error', now()->subHours(5)->toDateTimeString());
        $this->logRow(WebLog::class, 'error', now()->subDays(3)->toDateTimeString());
        $web = $apps()['web'];
        $this->assertSame(['ok', true, 2, 0, 1], [$web['health'], $web['active'], $web['diagnostics']['activity_24h'], $web['diagnostics']['errors_1h'], $web['diagnostics']['errors_24h']]);
        $this->assertNotNull($web['diagnostics']['last_error_at']);
        $this->assertNotNull($web['diagnostics']['last_activity_at']);
    }

    /**
     * @description An application without a public part (no switch) reports active null; its
     *   health still follows its errors.
     * @input Test application without availability(): an error now.
     * @output active null, health warning, errors_1h 1.
     */
    public function test_application_without_public_part(): void
    {
        config(['apps.apps' => [InternalTestApp::class], 'apps.enabled' => []]);
        $this->signIn($this->sysadmin());
        $this->logRow(CoreLog::class, 'error');

        $app = collect($this->getJson('/api/core/apps/status')->json('data'))->firstWhere('id', 'internal');
        $this->assertSame([null, 'warning', 1], [$app['active'], $app['health'], $app['diagnostics']['errors_1h']]);
    }

    /**
     * @description The link "errors" of the page Applications: the log of an application with
     *   `preset=errors` lists only the errors; another preset value changes nothing.
     * @input web log: create, error, update; GET web/logs?preset=errors; ?preset=nonsense.
     * @output 1 row (error); 3 rows.
     */
    public function test_log_preset_errors(): void
    {
        $this->signIn($this->sysadmin());
        $this->logRow(WebLog::class, 'create');
        $this->logRow(WebLog::class, 'error');
        $this->logRow(WebLog::class, 'update');

        $rows = $this->getJson('/api/web/logs?preset=errors')->assertOk()->json('data');
        $this->assertSame(['error'], array_column($rows, 'event_type'));
        $this->assertCount(3, $this->getJson('/api/web/logs?preset=nonsense')->assertOk()->json('data'));
    }

    /**
     * @description Every audit log has the indexes of the date and of the event type with the
     *   date (AuditLogSchema); the migration adds them to an existing log without them, skips a
     *   log that has them and removes them again on down().
     * @input web_logs of the test schema; then the indexes dropped and the migration run up/down.
     * @output indexes present; after drop + up present again; up twice no error; after down gone.
     */
    public function test_audit_logs_are_indexed(): void
    {
        $date = AuditLogSchema::dateIndex('web_logs');
        $event = AuditLogSchema::eventIndex('web_logs');
        $this->assertTrue(Schema::hasIndex('web_logs', $date) && Schema::hasIndex('web_logs', $event));

        Schema::table('web_logs', function (Blueprint $t) use ($date, $event) {
            $t->dropIndex($date);
            $t->dropIndex($event);
        });
        $migration = require base_path('database/migrations/2026_11_30_000002_index_audit_logs.php');
        $migration->up();
        $migration->up();
        $this->assertTrue(Schema::hasIndex('web_logs', $date) && Schema::hasIndex('web_logs', $event));
        $this->assertTrue(Schema::hasIndex('core_logs', AuditLogSchema::dateIndex('core_logs')));

        $migration->down();
        $this->assertFalse(Schema::hasIndex('web_logs', $date) || Schema::hasIndex('web_logs', $event));
    }

    /**
     * @description The switch of the web is read fresh from its settings row.
     * @input Web settings off with a text.
     * @output web offline, active false, the text.
     */
    public function test_web_maintenance_is_reported(): void
    {
        $this->signIn($this->sysadmin());
        WebSiteSetting::create(['is_web_active' => false, 'web_maintenance_message' => 'Moving servers']);

        $web = collect($this->getJson('/api/core/apps/status')->json('data'))->firstWhere('id', 'web');
        $this->assertSame(['offline', false, 'Moving servers'], [$web['health'], $web['active'], $web['maintenance_message']]);
    }
}

/** @description Test application without a public part (no switch). */
final class InternalTestApp extends AppManifest
{
    /** @description Test id. */
    public function id(): string
    {
        return 'internal';
    }

    /** @description Test tab permission. */
    public function tabPermission(): string
    {
        return 'view-internal';
    }

    /** @description The core log (any log model). */
    public function logModel(): string
    {
        return CoreLog::class;
    }
}
