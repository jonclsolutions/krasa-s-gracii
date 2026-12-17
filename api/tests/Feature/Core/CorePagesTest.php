<?php

/**
 * @file CorePagesTest.php
 * @path api/tests/Feature/Core/CorePagesTest.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Feature tests of the optional core pages (config/core_pages.php, CorePages): a
 *   switched-off page has no API, no permissions and no page of the manual, without the languages
 *   only Czech exists, the dashboard does not link the missing page of the applications; without the
 *   cookies there are no consents, no cookie policy and no Google Analytics, without the terms no
 *   terms and conditions; and the
 *   switches of the API and of the frontend are the same.
 * @dependencies
 * - Tests\TestCase (switches every page on); CorePagesWebApp (test application with its own
 *   languages, in maintenance); ../erp/src/app/core/config/core-pages.ts.
 */

namespace Tests\Feature\Core;

use App\Models\Core\CoreCalendarEvent;
use App\Models\Core\CoreLog;
use App\Models\Core\CorePermission;
use App\Models\Core\CoreRetentionSetting;
use App\Models\Legal\CookieConsent;
use App\Models\Legal\DocumentSection;
use App\Models\Legal\DocumentType;
use App\Models\Legal\SiteSetting;
use App\Support\Apps\AppAvailability;
use App\Support\Apps\AppManifest;
use App\Support\I18n\LanguageCatalog;
use App\Support\Legal\LegalDocuments;
use App\Support\Time\AppTime;
use Database\Seeders\BaseDataSeeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * @description Switches calendar, apps, languages, cookies and terms.
 */
class CorePagesTest extends TestCase
{
    /**
     * @description Calendar off: its endpoints do not exist, for the sysadmin either; the rest of the
     *   core works.
     * @input Sysadmin; core_pages.calendar false; agenda and the three writes of events; releases.
     * @output 404 four times and no event stored; releases 200; with the calendar on the agenda is 200.
     */
    public function test_calendar_off(): void
    {
        $this->signIn($this->sysadmin());
        $range = '/api/core/agenda?from=2026-12-01&to=2026-12-31';
        $this->getJson($range)->assertOk();

        config(['core_pages.calendar' => false]);
        $this->getJson($range)->assertNotFound();
        $this->postJson('/api/core/calendar-events', ['date' => '2026-12-20', 'title' => 'X'])->assertNotFound();
        $this->putJson('/api/core/calendar-events/1', ['title' => 'X'])->assertNotFound();
        $this->deleteJson('/api/core/calendar-events/1')->assertNotFound();
        $this->assertSame(0, CoreCalendarEvent::count());
        $this->getJson('/api/core/releases')->assertOk();
    }

    /**
     * @description A switched-off page stays closed for a signed-out visitor too.
     * @input No session; calendar and languages off.
     * @output 401 - the sign-in is checked first, nothing tells which pages exist.
     */
    public function test_signed_out(): void
    {
        config(['core_pages.calendar' => false, 'core_pages.languages' => false]);
        $this->getJson('/api/core/agenda')->assertUnauthorized();
        $this->getJson('/api/core/languages')->assertUnauthorized();
    }

    /**
     * @description Languages off: the page and the choice of an application have no API and only
     *   Czech exists for everybody; the stored file keeps the other languages.
     * @input languages.json with cz, en, pl and the test application offering all; languages off.
     * @output core/languages and languages/{module} writes 404; the public lists of the languages
     *   only cz; after switching on again all three are back.
     */
    public function test_languages_off(): void
    {
        $storage = sys_get_temp_dir() . '/core-pages-' . uniqid();
        File::makeDirectory($storage . '/app/public/translations', 0755, true);
        $this->app->useStoragePath($storage);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($storage));
        config(['apps.apps' => [CorePagesWebApp::class], 'apps.enabled' => []]);
        $entry = fn (string $code) => ['code' => $code, 'name' => strtoupper($code), 'isBuiltIn' => $code === 'cz', 'icon_path' => null];
        File::put(LanguageCatalog::path(), json_encode([
            'languages' => [$entry('cz'), $entry('en'), $entry('pl')],
            'modules'   => ['pages-web' => [['code' => 'cz', 'active' => true], ['code' => 'en', 'active' => true], ['code' => 'pl', 'active' => false]]],
        ]));
        $codes = fn (string $url) => array_column($this->getJson($url)->assertOk()->json('data'), 'code');
        $this->signIn($this->sysadmin());
        $this->assertSame(['cz', 'en', 'pl'], $codes('/api/languages/pages-web'));

        config(['core_pages.languages' => false]);
        $this->getJson('/api/core/languages')->assertNotFound();
        $this->postJson('/api/core/languages', ['code' => 'de', 'name' => 'Deutsch'])->assertNotFound();
        $this->postJson('/api/languages/pages-web', ['languages' => []])->assertNotFound();
        $this->getJson('/api/languages/pages-web/completeness')->assertNotFound();
        $this->deleteJson('/api/languages/pages-web/en')->assertNotFound();
        $this->assertSame(['cz'], $codes('/api/languages/pages-web'));
        $this->assertSame(['cz'], $codes('/api/languages'));
        $this->assertSame(['cz'], LanguageCatalog::activeCodesOfAll());

        config(['core_pages.languages' => true]);
        $this->assertSame(['cz', 'en', 'pl'], $codes('/api/languages/pages-web'));
    }

    /**
     * @description A module that has stored nothing yet also offers only Czech.
     * @input No languages.json (a new installation); languages off.
     * @output cz only, for the module and the catalog.
     */
    public function test_languages_off_on_a_new_installation(): void
    {
        $storage = sys_get_temp_dir() . '/core-pages-' . uniqid();
        File::makeDirectory($storage, 0755, true);
        $this->app->useStoragePath($storage);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($storage));
        config(['core_pages.languages' => false]);

        $this->assertSame(['cz'], LanguageCatalog::codes());
        $this->assertSame(['cz'], array_column(LanguageCatalog::moduleLanguages('anything'), 'code'));
    }

    /**
     * @description The permissions of the languages are not offered to a role.
     * @input core-languages-view and core-logs-view in the database; languages on, then off.
     * @output GET core/permissions with both keys, then without core-languages-view.
     */
    public function test_permissions_of_a_page_that_is_off(): void
    {
        CorePermission::firstOrCreate(['permission_key' => 'core-languages-view'], ['description' => 'Languages', 'module' => 'core']);
        CorePermission::firstOrCreate(['permission_key' => 'core-logs-view'], ['description' => 'Logs', 'module' => 'core']);
        $this->signIn($this->sysadmin());
        $offered = fn () => array_column($this->getJson('/api/core/permissions')->assertOk()->json('data'), 'permission_key');
        $this->assertContains('core-languages-view', $offered());

        config(['core_pages.languages' => false]);
        $this->assertNotContains('core-languages-view', $offered());
        $this->assertContains('core-logs-view', $offered());
    }

    /**
     * @description The manual has no page of a switched-off core page - not even for the sysadmin.
     * @input Sysadmin; all three pages off.
     * @output Pages calendar, apps and languages are not in the menu and answer 404; the manual of the
     *   logs stays.
     */
    public function test_manual_of_a_page_that_is_off(): void
    {
        $this->signIn($this->sysadmin());
        $menu = fn () => array_column($this->getJson('/api/knowledge-base?lang=cz')->assertOk()->json('data'), 'id');
        $this->assertSame([], array_diff(['calendar', 'apps', 'languages'], $menu()));

        config(['core_pages' => ['calendar' => false, 'apps' => false, 'languages' => false]]);
        $this->assertSame([], array_intersect(['calendar', 'apps', 'languages'], $menu()));
        $this->assertContains('core-logs', $menu());
        foreach (['calendar', 'apps', 'languages'] as $page) {
            $this->getJson("/api/knowledge-base/pages/{$page}")->assertNotFound();
        }
    }

    /**
     * @description Without the page Applications the attention of the core dashboard leads to the
     *   application itself; the state of the applications (the maintenance switch of their
     *   dashboards) keeps its API.
     * @input Sysadmin; a test application in maintenance; apps on, then off.
     * @output apps_maintenance links /admin/core/apps, then /admin/pages-web; core/apps/status 200.
     */
    public function test_applications_page_off(): void
    {
        config(['apps.apps' => [CorePagesWebApp::class], 'apps.enabled' => []]);
        $this->signIn($this->sysadmin());
        $link = fn () => collect($this->getJson('/api/core/dashboard/attention?module=core')->assertOk()->json('data.items'))->firstWhere('key', 'apps_maintenance')['link'];
        $this->assertSame('/admin/core/apps', $link());

        config(['core_pages.apps' => false]);
        $this->assertSame('/admin/pages-web', $link());
        $this->getJson('/api/core/apps/status')->assertOk();
    }

    /**
     * @description Cookies off: the bar can store no consent, the dashboard and the retention do not
     *   know them, the Google Analytics ID is neither sent to the website nor changed; consents stored
     *   before still expire.
     * @input Sysadmin; a company profile with a GA ID switched on; cookies on, then off; a save with
     *   another GA ID; one stored consent.
     * @output On: consent 204, metric and retention present, ID public. Off: 404, metric and retention
     *   gone, ID null and the stored one untouched; with a stored consent the retention is back.
     */
    public function test_cookies_off(): void
    {
        $profile = ['company_name' => 'Firma', 'contact_email' => 'a@example.com', 'contact_phone' => '+420 111 222 333', 'address' => 'Praha', 'ico' => '1', 'dic' => 'CZ1', 'brand_tagline' => 'Slogan', 'brand_tagline_i18n' => ['cz' => 'Slogan']];
        SiteSetting::create($profile + ['google_analytics_id' => 'G-ABC12345', 'hidden_fields' => []]);
        $this->signIn($this->sysadmin());
        $consent = ['consent_id' => '11111111-1111-4111-8111-111111111111', 'version' => 1, 'functional' => true, 'analytics' => false, 'marketing' => false];
        $metrics = fn () => array_column($this->getJson('/api/core/dashboard/trends?module=core&range=1m')->assertOk()->json('data.metrics'), 'key');
        $public = fn () => $this->getJson('/api/public/legal/config')->assertOk()->json('data.settings.google_analytics_id');
        $this->postJson('/api/cookie-consents', $consent)->assertSuccessful();
        CookieConsent::query()->delete();
        $this->assertContains('cookie_consents', $metrics());
        $this->assertArrayHasKey('cookie_consents', CoreRetentionSetting::defaults());
        $this->assertSame('G-ABC12345', $public());

        config(['core_pages.cookies' => false]);
        $this->postJson('/api/cookie-consents', $consent)->assertNotFound();
        $this->assertSame(0, CookieConsent::count());
        $this->assertNotContains('cookie_consents', $metrics());
        $this->assertArrayNotHasKey('cookie_consents', CoreRetentionSetting::defaults());
        $this->assertNull($public());
        $this->putJson('/api/legal/config/settings', $profile + ['google_analytics_id' => 'G-NEW00000', 'hidden_fields' => []])->assertOk();
        $this->assertSame('G-ABC12345', SiteSetting::firstOrFail()->google_analytics_id);

        CookieConsent::create($consent);
        $this->assertArrayHasKey('cookie_consents', CoreRetentionSetting::defaults());
    }

    /**
     * @description The legal documents of the switched-off parts do not exist - neither in the
     *   administration nor for the visitors, also when a version was published before.
     * @input Types gdpr, tos, cookies, each with a published version; terms and cookies on, then off.
     * @output All three, then only gdpr; public/legal/tos and /cookies 404, /gdpr 200.
     */
    public function test_documents_of_the_parts_that_are_off(): void
    {
        foreach (['gdpr', 'tos', 'cookies'] as $slug) {
            $type = DocumentType::create(['slug' => $slug, 'title' => strtoupper($slug)]);
            DocumentSection::create(['document_type_id' => $type->id, 'position' => 1, 'lang' => 'cz', 'heading' => 'Úvod', 'content' => 'Text']);
            LegalDocuments::publish($type->id, 'cz', AppTime::today(AppTime::displayZone()), null);
        }
        $this->signIn($this->sysadmin());
        $slugs = fn () => array_column($this->getJson('/api/legal/document-types')->assertOk()->json('data'), 'slug');
        $this->assertSame(['gdpr', 'tos', 'cookies'], $slugs());
        $this->getJson('/api/public/legal/tos')->assertOk();

        config(['core_pages.terms' => false, 'core_pages.cookies' => false]);
        $this->assertSame(['gdpr'], $slugs());
        $this->getJson('/api/public/legal/tos')->assertNotFound();
        $this->getJson('/api/public/legal/cookies')->assertNotFound();
        $this->getJson('/api/public/legal/gdpr')->assertOk();
    }

    /**
     * @description The base data of a repository only in Czech without cookies and terms: the Czech
     *   privacy policy is the only legal document; it can be published only after the operator fills in
     *   what the company profile does not know.
     * @input The three switches off; BaseDataSeeder twice; then the two placeholders written.
     * @output Type gdpr with 8 Czech sections (once); publishing refused for the register entry, the
     *   hosting and the phone missing in the company profile; then published without any known placeholder left.
     */
    public function test_base_data_of_a_czech_website(): void
    {
        Storage::fake('public');
        config(['core_pages.languages' => false, 'core_pages.terms' => false, 'core_pages.cookies' => false]);
        $this->seed(BaseDataSeeder::class);
        $this->seed(BaseDataSeeder::class);

        $this->assertSame(['gdpr'], DocumentType::pluck('slug')->all());
        $type = DocumentType::firstOrFail();
        $this->assertSame(array_fill(0, 8, 'cz'), DocumentSection::pluck('lang')->all());
        $today = AppTime::today(AppTime::displayZone());
        $this->assertEqualsCanonicalizing(['Commercial register entry', 'Hosting provider', 'Phone'], LegalDocuments::unresolved(LegalDocuments::preview($type->id, 'cz', $today)));

        DocumentSection::all()->each(fn (DocumentSection $section) => $section->update([
            'content' => str_replace(['[Commercial register entry]', '[Hosting provider]'], ['zapsaná v živnostenském rejstříku', 'Hosting s.r.o.'], $section->content),
        ]));
        SiteSetting::firstOrFail()->update(['contact_phone' => '+420 111 222 333']);
        $version = LegalDocuments::publish($type->id, 'cz', $today, null);
        $this->assertStringContainsString('Hosting s.r.o.', $version->sections[4]['content']);
        $this->assertSame([], LegalDocuments::unresolved($version->sections));
    }

    /**
     * @description The demo data leave out what the repository does not have.
     * @input Calendar and cookies off; demo:core --days=7 in a local environment.
     * @output '0 cookie consents, 0 calendar events'.
     */
    public function test_demo_data_without_the_parts_that_are_off(): void
    {
        $this->app['env'] = 'local';
        config(['core_pages.calendar' => false, 'core_pages.cookies' => false]);
        $this->artisan('demo:core', ['--days' => 7])->expectsOutputToContain('0 cookie consents, 0 calendar events')->assertSuccessful();
        $this->assertSame(0, CookieConsent::count());
    }

    /**
     * @description The API and the frontend of the repository have the same pages.
     * @input config/core_pages.php and CORE_PAGES of erp/src/app/core/config/core-pages.ts, as they
     *   are in the repository.
     * @output The same keys with the same values.
     */
    public function test_api_and_frontend_have_the_same_switches(): void
    {
        $file = base_path('../erp/src/app/core/config/core-pages.ts');
        if (!is_file($file)) {
            $this->markTestSkipped('The frontend is not part of this checkout.');
        }
        $this->assertSame(1, preg_match('/CORE_PAGES: Record<CorePage, boolean> = \{(.*?)\};/s', (string) file_get_contents($file), $block));
        preg_match_all('/^\s*(\w+): (true|false),$/m', $block[1], $rows);
        $frontend = array_map(fn (string $value) => $value === 'true', array_combine($rows[1], $rows[2]));

        $this->assertNotEmpty($frontend);
        $this->assertEquals(require config_path('core_pages.php'), $frontend);
    }
}

/** @description Test application with its own languages whose public part is in maintenance. */
class CorePagesWebApp extends AppManifest
{
    /** @description See AppManifest::id(). */
    public function id(): string
    {
        return 'pages-web';
    }

    /** @description See AppManifest::tabPermission(). */
    public function tabPermission(): string
    {
        return 'view-pages-web';
    }

    /** @description See AppManifest::logModel() - the core log (no table of its own). */
    public function logModel(): string
    {
        return CoreLog::class;
    }

    /** @description See AppManifest::translationPermission(). */
    public function translationPermission(): ?string
    {
        return 'pages-web-update';
    }

    /** @description See AppManifest::availability(). */
    public function availability(): AppAvailability
    {
        return new AppAvailability(false, null);
    }
}
