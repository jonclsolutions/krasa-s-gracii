<?php

/**
 * @file DemoWebDataCommandTest.php
 * @path api/tests/Apps/Web/Feature/DemoWebDataCommandTest.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Feature tests of `php artisan demo:web` (DemoWebDataCommand): it refuses to run outside a local
 *   installation; a local run writes marked rows of the web log over the period that the
 *   dashboard shows, repeats without doubling, and `--remove` deletes only the demo rows.
 * @dependencies
 * - Tests\TestCase (InteractsWithAccounts); the clock frozen at 2026-12-07 10:00 UTC.
 */

namespace Tests\Apps\Web\Feature;

use App\Apps\Web\Models\WebLog;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * @description php artisan demo:web [--days] [--remove].
 */
class DemoWebDataCommandTest extends TestCase
{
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
     * @description Outside APP_ENV=local nothing is written.
     * @input Environment testing; demo:web.
     * @output Exit 1 with the reason; no demo record.
     */
    public function test_refuses_outside_a_local_installation(): void
    {
        $this->artisan('demo:web')->expectsOutputToContain('local installation')->assertExitCode(1);
        $this->assertSame(0, WebLog::count());
    }

    /**
     * @description A local run writes marked rows that the dashboard shows; a second run replaces
     *   them; a bad --days is refused; --remove deletes only the demo rows.
     * @input Local; a real row; demo:web --days=30 twice; --days=3; the dashboard as the sysadmin;
     *   --remove.
     * @output marked rows, none in the future; the same count after the second run; exit 1 for 3;
     *   the dashboard has changes and errors > 0; after --remove only the real row.
     */
    public function test_writes_marked_records_and_removes_only_them(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        WebLog::query()->insert(['origin' => '10.0.0.1', 'event_type' => 'update', 'module' => 'WebFaqItem', 'description' => 'Real row', 'created_at' => now()]);
        $demo = fn () => WebLog::where('description', 'like', '[demo] %');
        $this->artisan('demo:web --days=30')->assertExitCode(0);
        $first = $demo()->count();
        $this->assertGreaterThan(5, $first);
        $this->assertSame(0, $demo()->where('created_at', '>', now())->count());
        $this->artisan('demo:web --days=30')->assertExitCode(0);
        $this->assertSame($first, $demo()->count());
        $this->artisan('demo:web --days=3')->assertExitCode(1);

        $this->signIn($this->sysadmin());
        $metrics = collect($this->getJson('/api/core/dashboard/trends?module=web&range=1m')->assertOk()->json('data.metrics'))->keyBy('key');
        $this->assertGreaterThan(0, $metrics['changes']['current_sum']);
        $this->assertGreaterThan(0, $metrics['errors']['current_sum']);
        $this->artisan('demo:web --remove')->assertExitCode(0);
        $this->assertSame(['Real row'], WebLog::pluck('description')->all());
    }
}
