<?php

/**
 * @file AgendaTest.php
 * @path api/tests/Integration/AgendaTest.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Feature tests of the admin calendar agenda (CoreAgendaController): the dated
 *   events of a range (coupon start / end, project deadline, lead follow-up, order-form link
 *   expiry, activation link expiry), the reminders of open work with their counts, every source
 *   only with its view permission and the tab permission of its module, range validation and no
 *   personal details in the answer.
 * @dependencies
 * - Tests\TestCase (InteractsWithAccounts); the clock frozen at
 *   2026-11-11 10:00.
 */

namespace Tests\Integration;

use App\Models\AccountActivationToken;
use App\Models\Core\CoreSecurityEvent;
use App\Apps\Web\Models\WebJobApplication;
use App\Apps\Web\Models\WebRawRequestCommission;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * @description GET /api/core/agenda.
 */
class AgendaTest extends TestCase
{
    /** @description Range of the month view of November 2026. */
    private const RANGE = '/api/core/agenda?from=2026-10-26&to=2026-12-06';

    /**
     * @description Freezes the clock and creates one item of every source.
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-11 10:00:00');

        foreach (['new', 'new', 'new', 'interview'] as $index => $state) {
            WebJobApplication::forceCreate(['first_name' => 'A', 'last_name' => "B{$index}", 'email' => "a{$index}@x.cz", 'position_name' => 'Dev', 'state' => $state]);
        }
        WebRawRequestCommission::forceCreate(['thema' => 'other', 'contact_email' => 'c@x.cz', 'order_description' => 'x', 'status' => 'new']);
        CoreSecurityEvent::forceCreate(['fingerprint' => str_repeat('a', 64), 'event_type' => 'x', 'first_seen_at' => now(), 'last_seen_at' => now(), 'status' => 'new']);
        $pending = $this->user(['user_email' => 'new.admin@x.cz', 'activated_at' => null]);
        AccountActivationToken::forceCreate(['user_id' => $pending->id, 'token_hash' => hash('sha256', 'a'), 'expires_at' => '2026-11-13 08:00:00']);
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
     * @description The sysadmin sees every source: the events of the range and the reminders with
     *   counts, links and the oldest date.
     * @input Month view range of November 2026.
     * @output today 2026-11-11; event activation (11-13, deep link, icon user); modules personal, web,
     *   core; reminders job applicants 3, inquiries 1, security events 1 - each linking the list
     *   preset of its page.
     */
    public function test_sysadmin_gets_all_events_and_reminders(): void
    {
        $this->signIn($this->sysadmin());
        $data = $this->getJson(self::RANGE)->assertOk()->json('data');

        $this->assertSame('2026-11-11', $data['today']);
        $this->assertSame(['personal', 'web', 'core'], $data['modules']);
        $this->assertSame([['activation_expiry', '2026-11-13', 'new.admin@x.cz', 'warning', 'user']],
            array_map(fn ($e) => [$e['type'], $e['date'], $e['subject'], $e['severity'], $e['icon']], $data['events']));
        $this->assertMatchesRegularExpression('#^/admin/core/administrators\?record=\d+$#', $data['events'][0]['link']);

        $this->assertSame(['job_applications_new' => 3, 'inquiries_new' => 1, 'security_events_new' => 1], array_column($data['reminders'], 'count', 'type'));
        $this->assertSame([
            'job_applications_new' => '/admin/web/job-applications?preset=new', 'inquiries_new' => '/admin/web/user-request?preset=new',
            'security_events_new' => '/admin/core/security-events?preset=new',
        ], array_column($data['reminders'], 'link', 'type'));
        $this->assertSame('2026-11-11', $data['reminders'][0]['since']);
    }

    /**
     * @description The list preset of every reminder link shows exactly the counted records (the
     *   same query scope on the list endpoint of the page).
     * @input Sysadmin; GET each list with its preset.
     * @output applicants 3, inquiries 1, security events 1; an unknown preset changes nothing (4).
     */
    public function test_list_presets_match_the_reminders(): void
    {
        $this->signIn($this->sysadmin());
        $total = fn (string $url) => $this->getJson($url)->assertOk()->json('meta.total');

        $this->assertSame(3, $total('/api/web/job_applications?preset=new'));
        $this->assertSame(1, $total('/api/web/raw_request_commissions?preset=new'));
        $this->assertSame(1, $total('/api/core/security_events?preset=new'));
        $this->assertSame(4, $total('/api/web/job_applications?preset=nope'));
    }

    /**
     * @description The days of the calendar in another zone (issue #86, audit 2026-12-03 3rd round,
     *   V2): an own event of today of the person is not overdue yet although UTC is already the next day.
     * @input Clock 2026-11-20 03:00 UTC (19. 11. 22:00 in New York); X-Timezone America/New_York;
     *   own open events 2026-11-19 and 2026-11-18.
     * @output event 11-19 severity info, 11-18 danger.
     */
    public function test_days_in_another_zone(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-20 03:00:00', 'UTC'));
        $admin = $this->sysadmin();
        foreach (['2026-11-19', '2026-11-18'] as $date) {
            \App\Models\Core\CoreCalendarEvent::forceCreate(['user_id' => $admin->id, 'date' => $date, 'title' => "E {$date}", 'is_done' => false]);
        }
        $this->signIn($admin);

        $events = collect($this->getJson(self::RANGE, ['X-Timezone' => 'America/New_York'])->assertOk()->json('data.events'));
        $personal = $events->where('type', 'personal')->mapWithKeys(fn ($event) => [$event['date'] => $event['severity']])->all();
        $this->assertSame(['2026-11-18' => 'danger', '2026-11-19' => 'info'], collect($personal)->sortKeys()->all());
    }

    /**
     * @description Own unfinished events of past days are listed as overdue (also of an earlier
     *   month, the oldest first); done, future and other admins' events are not.
     * @input Sysadmin with events 2026-09-01 (open), 2026-11-10 (open), 2026-11-09 (done),
     *   2026-11-20 (open); another admin's 2026-11-01 (open).
     * @output overdue 09-01, 11-10 with severity danger and icon bell.
     */
    public function test_overdue_personal_events(): void
    {
        $admin = $this->sysadmin();
        $other = $this->user();
        foreach ([['2026-09-01', false, $admin], ['2026-11-10', false, $admin], ['2026-11-09', true, $admin], ['2026-11-20', false, $admin], ['2026-11-01', false, $other]] as [$date, $done, $owner]) {
            \App\Models\Core\CoreCalendarEvent::forceCreate(['user_id' => $owner->id, 'date' => $date, 'title' => "E {$date}", 'is_done' => $done]);
        }
        $this->signIn($admin);

        $overdue = $this->getJson(self::RANGE)->assertOk()->json('data.overdue');
        $this->assertSame(['2026-09-01', '2026-11-10'], array_column($overdue, 'date'));
        $this->assertSame(['danger', 'danger'], array_column($overdue, 'severity'));
        $this->assertSame(['bell', 'bell'], array_column($overdue, 'icon'));
    }

    /**
     * @description Only the sources of the user's view permissions (with the tab permission of
     *   the module); nothing personal of the sources is returned (no e-mails of applicants /
     *   inquiries); `modules` lists the visible modules.
     * @input Account with view-web + web-job-applications-view; account without permissions.
     * @output No event; reminder job applicants only (no inquiries); modules personal, web; no 'a0@x.cz' / 'c@x.cz' in the answer; the account without
     *   permissions gets 200 with nothing and only the personal module.
     */
    public function test_sources_follow_the_permissions(): void
    {
        $this->signIn($this->userWith(['view-web', 'web-job-applications-view']));
        $response = $this->getJson(self::RANGE)->assertOk();
        $this->assertSame([], $response->json('data.events'));
        $this->assertSame(['job_applications_new'], array_column($response->json('data.reminders'), 'type'));
        $this->assertSame(['personal', 'web'], $response->json('data.modules'));
        $this->assertStringNotContainsString('a0@x.cz', $response->getContent());
        $this->assertStringNotContainsString('c@x.cz', $response->getContent());

        $this->signIn($this->user());
        $this->getJson(self::RANGE)->assertOk()->assertJsonPath('data.events', [])->assertJsonPath('data.reminders', [])
            ->assertJsonPath('data.modules', ['personal']);
    }

    /**
     * @description Without the tab permission of a module (the module is hidden in the admin
     *   menu) none of its sources is returned, even with the page permissions.
     * @input Account with the page view permissions of web and core, but only the tab permission
     *   view-web.
     * @output Only web reminders (no expiring activation); modules personal, web.
     */
    public function test_module_without_tab_permission_is_hidden(): void
    {
        $this->signIn($this->userWith(['view-web', 'web-job-applications-view', 'web-user-requests-view', 'core-administrators-view', 'core-security-view']));
        $data = $this->getJson(self::RANGE)->assertOk()->json('data');
        $this->assertSame([], $data['events']);
        $this->assertSame(['web'], array_values(array_unique(array_column($data['reminders'], 'module'))));
        $this->assertSame(['personal', 'web'], $data['modules']);
    }

    /**
     * @description Signed in only; the range is required, ordered and at most 62 days.
     * @input Guest; missing range; to before from; 3 months.
     * @output 401; 422 from / to; 422 to; 422.
     */
    public function test_range_validation(): void
    {
        $this->getJson(self::RANGE)->assertUnauthorized();

        $this->signIn($this->user());
        $this->getJson('/api/core/agenda')->assertStatus(422)->assertJsonValidationErrors(['from', 'to']);
        $this->getJson('/api/core/agenda?from=2026-11-10&to=2026-11-01')->assertStatus(422)->assertJsonValidationErrors(['to']);
        $this->getJson('/api/core/agenda?from=2026-01-01&to=2026-04-01')->assertStatus(422);
    }
}
