<?php

/**
 * @file PublicFormGuardTest.php
 * @path api/tests/Feature/Core/PublicFormGuardTest.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Feature tests of the anti-abuse protection of the public web forms
 *   (PublicFormGuard + the named limiter `public-form`): captcha on every submission, quota per
 *   recipient e-mail address, limits per IP and form that are never shared between visitors, the
 *   and the parsing of TRUSTED_PROXIES (config/trustedproxy.php).
 * @dependencies
 * - Tests\TestCase, CommonFixtures (captcha); Http fakes; a test route with the
 *   guard - this repository has no public form, the core offers the guard to its applications.
 */

namespace Tests\Feature\Core;

use App\Http\Middleware\PublicFormGuard;
use App\Models\Core\CoreSecurityEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\Support\CommonFixtures;
use Tests\TestCase;

/**
 * @description POST /api/test-form - a public form with the limit and the guard, as an application registers it.
 */
class PublicFormGuardTest extends TestCase
{
    use CommonFixtures;

    /** @var int Submissions that reached the controller. */
    private int $stored = 0;

    /**
     * @description The test route (validates a message, counts what it stores); the captcha is accepted
     *   unless a test says otherwise.
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        Route::post('api/test-form', function (Request $request) {
            $request->validate(['contact_email' => 'required|email', 'message' => 'required|string|min:3']);
            $this->stored++;

            return response()->json(['data' => ['id' => $this->stored]], 201);
        })->middleware(['api', 'throttle:public-form', 'public.form:test_form,contact_email']);
        $this->fakeCaptcha();
    }

    /**
     * @description Restores TRUSTED_PROXIES after the config test.
     * @return void
     */
    protected function tearDown(): void
    {
        $this->setEnvironment('TRUSTED_PROXIES', null);
        parent::tearDown();
    }

    /**
     * @description Sends the form from one IP address.
     * @param array<string, mixed> $overrides Field overrides.
     * @param string $ip REMOTE_ADDR of the visitor.
     * @return \Illuminate\Testing\TestResponse
     */
    private function submit(array $overrides = [], string $ip = '10.0.0.1')
    {
        $data = array_merge([
            'contact_email' => 'client@example.com', 'message' => 'Please call me.',
        ] + $this->captcha(), $overrides);

        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->postJson('/api/test-form', $data);
    }

    /**
     * @description A missing or rejected captcha stops the submission before the controller and
     *   is recorded as the security event `form_captcha_failed` with the name of the form.
     * @input No captcha_token; then a token Cloudflare rejects.
     * @output 422 with captcha_required twice; nothing stored; event form_captcha_failed (form test_form) with 2 occurrences
     *   (repeated events of one IP are aggregated).
     */
    public function test_captcha_is_required(): void
    {
        $this->submit(['captcha_token' => null])->assertStatus(422)->assertJsonPath('captcha_required', true);

        $this->fakeCaptcha(false);
        $this->submit()->assertStatus(422)->assertJsonPath('captcha_required', true);

        $this->assertSame(0, $this->stored);
        $event = CoreSecurityEvent::where('event_type', 'form_captcha_failed')->sole();
        $this->assertSame(2, (int) $event->occurrences);
        $this->assertSame('test_form', $event->context_data['form'] ?? null);
    }

    /**
     * @description A filled honeypot (hidden field a person never fills) is a bot: the submission
     *   is dropped silently - no error the bot could learn from, nothing stored, the
     *   recipient quota untouched; only the event `form_honeypot`. An empty field passes.
     * @input website 'http://spam.example' (×4, same e-mail); then website '' once.
     * @output 204 ×4; nothing stored; an event form_honeypot per IP (form test_form); then 201.
     */
    public function test_honeypot_drops_bot_submissions_silently(): void
    {
        for ($i = 0; $i < PublicFormGuard::RECIPIENT_PER_HOUR + 1; $i++) {
            $this->submit([PublicFormGuard::HONEYPOT_FIELD => 'http://spam.example'], "10.0.6.{$i}")->assertNoContent();
        }

        $this->assertSame(0, $this->stored);
        $events = CoreSecurityEvent::where('event_type', 'form_honeypot')->get();
        $this->assertCount(PublicFormGuard::RECIPIENT_PER_HOUR + 1, $events);
        $this->assertSame('test_form', $events->first()->context_data['form'] ?? null);

        $this->submit([PublicFormGuard::HONEYPOT_FIELD => ''], '10.0.7.1')->assertCreated();
    }

    /**
     * @description The honeypot of a page opened before the release (`website`) still catches bots,
     *   and no field the guard reads before the validation crashes on an array (VP-25 / VP-28).
     * @input website 'x'; website[] ['x']; captcha_token[] ['x']; contact_email[] ['x'].
     * @output 204, 204, 422 captcha_required, 422 - never 500; nothing stored.
     */
    public function test_legacy_honeypot_and_array_values(): void
    {
        $this->submit([PublicFormGuard::LEGACY_HONEYPOT_FIELD => 'x'], '10.0.8.1')->assertNoContent();
        $this->submit([PublicFormGuard::LEGACY_HONEYPOT_FIELD => ['x']], '10.0.8.2')->assertNoContent();
        $this->submit(['captcha_token' => ['x']], '10.0.8.3')->assertStatus(422)->assertJsonPath('captcha_required', true);
        $this->submit(['contact_email' => ['x']], '10.0.8.4')->assertStatus(422);

        $this->assertSame(0, $this->stored);
    }

    /**
     * @description The check at Cloudflare is hardened (VP-12): a token longer than 2048
     *   characters is refused without a call; with `services.turnstile.hostnames` set, a token
     *   solved on another site is refused; a short timeout is used.
     * @input Token of 2049 characters; hostnames ['example.org'] and Cloudflare answering
     *   hostname 'evil.example'; then hostname 'example.org'.
     * @output 422 (reason token_too_long, no request sent); 422 (reason foreign_hostname); 201.
     */
    public function test_captcha_token_length_and_hostname(): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake([config('services.turnstile.verify_url') => Http::response(['success' => true, 'hostname' => 'evil.example'])]);

        $this->submit(['captcha_token' => str_repeat('a', 2049)], '10.0.9.1')->assertStatus(422);
        Http::assertNothingSent();
        $this->assertSame('token_too_long', CoreSecurityEvent::where('event_type', 'form_captcha_failed')->sole()->context_data['reason'] ?? null);

        config(['services.turnstile.hostnames' => ['example.org']]);
        $this->submit([], '10.0.9.2')->assertStatus(422)->assertJsonPath('captcha_required', true);
        $this->assertTrue(CoreSecurityEvent::where('event_type', 'form_captcha_failed')->get()
            ->contains(fn ($event) => ($event->context_data['reason'] ?? null) === 'foreign_hostname'));

        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake([config('services.turnstile.verify_url') => Http::response(['success' => true, 'hostname' => 'Example.org'])]);
        $this->submit([], '10.0.9.3')->assertCreated();
        $this->assertSame(1, $this->stored);
    }

    /**
     * @description An unreachable Cloudflare API fails closed and is its own event, so a
     *   provider outage is not mistaken for an attack.
     * @input The Turnstile API throws a connection error.
     * @output 422 captcha_required; event form_captcha_service_error; nothing stored.
     */
    public function test_captcha_service_error_fails_closed(): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('down'));

        $this->submit()->assertStatus(422)->assertJsonPath('captcha_required', true);

        $this->assertSame(0, $this->stored);
        $this->assertSame(1, CoreSecurityEvent::where('event_type', 'form_captcha_service_error')->count());
    }

    /**
     * @description The quota of one recipient address counts only successful submissions: a
     *   visitor correcting a rejected form does not use it up, and the address is not stored in
     *   the cache key in plain text. Another address is not affected.
     * @input 2 invalid submissions, then RECIPIENT_PER_HOUR valid ones for client@example.com
     *        (different IPs, so the per-IP limit plays no role), one more, one for other@example.com.
     * @output 422 ×2, 201 ×3, then 429 with error_code RECIPIENT_LIMIT and retry_after; the other address 201.
     */
    public function test_recipient_quota_counts_successful_submissions_only(): void
    {
        $this->submit(['message' => ''], '10.0.1.1')->assertStatus(422);
        $this->submit(['message' => 'x'], '10.0.1.2')->assertStatus(422);

        for ($i = 0; $i < PublicFormGuard::RECIPIENT_PER_HOUR; $i++) {
            $this->submit(['contact_email' => 'Client@Example.com '], "10.0.2.{$i}")->assertCreated();
        }
        $this->submit([], '10.0.3.1')->assertStatus(429)
            ->assertJsonPath('error_code', 'RECIPIENT_LIMIT')
            ->assertJsonPath('retry_after', fn ($v) => is_int($v) && $v > 0);
        $this->submit(['contact_email' => 'other@example.com'], '10.0.3.2')->assertCreated();

        $this->assertSame(PublicFormGuard::RECIPIENT_PER_HOUR + 1, $this->stored);
    }

    /**
     * @description The per-IP limit belongs to ONE visitor: an IP over the limit is refused,
     *   while other visitors sending at the same moment still get through (no shared counter).
     * @input 5 submissions from 10.0.4.1 (distinct e-mails), a 6th; then 5 other IPs once each.
     * @output 201 ×5, 429; the other IPs 201 each.
     */
    public function test_ip_limit_is_per_visitor(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->submit(['contact_email' => "a{$i}@example.com"], '10.0.4.1')->assertCreated();
        }
        $this->submit(['contact_email' => 'a9@example.com'], '10.0.4.1')->assertStatus(429);

        for ($i = 0; $i < 5; $i++) {
            $this->submit(['contact_email' => "b{$i}@example.com"], "10.0.5.{$i}")->assertCreated();
        }
    }

    /**
     * @description config/trustedproxy.php reads TRUSTED_PROXIES: unset = no proxy is trusted,
     *   '*' = every proxy, otherwise a trimmed comma separated list.
     * @input Unset; '*'; ' 10.0.0.1 , ,172.16.0.0/12'.
     * @output null; '*'; ['10.0.0.1', '172.16.0.0/12'].
     */
    public function test_trusted_proxies_config(): void
    {
        $this->setEnvironment('TRUSTED_PROXIES', null);
        $this->assertNull((require config_path('trustedproxy.php'))['proxies']);

        $this->setEnvironment('TRUSTED_PROXIES', '*');
        $this->assertSame('*', (require config_path('trustedproxy.php'))['proxies']);

        $this->setEnvironment('TRUSTED_PROXIES', ' 10.0.0.1 , ,172.16.0.0/12');
        $this->assertSame(['10.0.0.1', '172.16.0.0/12'], (require config_path('trustedproxy.php'))['proxies']);
    }

    /**
     * @description The status of the website shares the per-IP bucket of the public reads of the
     *   core (600 a minute, audit VP-11).
     * @input GET languages, then web/public/status from one address.
     * @output Both X-RateLimit-Limit 600; the remaining count goes down across them.
     */
    public function test_status_shares_the_public_read_limit(): void
    {
        $first = $this->getJson('/api/languages');
        $status = $this->getJson('/api/web/public/status');

        $this->assertSame(['600', '600'], [$first->headers->get('X-RateLimit-Limit'), $status->headers->get('X-RateLimit-Limit')]);
        $this->assertSame((int) $first->headers->get('X-RateLimit-Remaining') - 1, (int) $status->headers->get('X-RateLimit-Remaining'));
    }
}
