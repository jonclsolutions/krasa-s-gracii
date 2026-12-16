<?php

/**
 * @file PublicSeoTest.php
 * @path api/tests/Integration/PublicSeoTest.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Feature tests of the routes for search engines (PublicSeoController, routes/seo.php):
 *   the bare domain redirects to the visitor's language (Accept-Language, English for robots,
 *   no cookie), robots.txt (private pages disallowed, API allowed, sitemap address), and the
 *   sitemap - the pages of every application in every active language with hreflang + x-default,
 *   nothing of an application in maintenance; a repository only in Czech (config/core_pages.php) has
 *   the same routes without a language in the addresses.
 * @dependencies Tests\TestCase; a temporary storage folder with translations/languages.json;
 *   WebSiteSetting, SecondTestApp.
 */

namespace Tests\Integration;

use App\Apps\Web\Models\WebSiteSetting;
use App\Apps\Web\WebApp;
use App\Support\Seo\PublicUrl;
use Illuminate\Support\Facades\File;
use Tests\Support\Apps\SecondTestApp;
use Tests\TestCase;

class PublicSeoTest extends TestCase
{
    /** @var string Temporary storage folder (languages.json is a real file). */
    private string $storage;

    /**
     * @description Temporary storage with languages: web cz + en (active), de (inactive); second application cz + en.
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = sys_get_temp_dir() . '/jsw-seo-' . uniqid();
        File::makeDirectory($this->storage . '/app/public/translations', 0755, true);
        $this->app->useStoragePath($this->storage);
        $languages = [];
        foreach (['web' => ['cz' => true, 'en' => true, 'de' => false], 'second' => ['cz' => true, 'en' => true]] as $module => $codes) {
            foreach ($codes as $code => $active) {
                $languages[] = ['code' => $code, 'module' => $module, 'name' => $code, 'active' => $active];
            }
        }
        File::put($this->storage . '/app/public/translations/languages.json', json_encode($languages));
        config(['app.frontend_url' => 'https://example.com/', 'apps.apps' => [WebApp::class, SecondTestApp::class], 'apps.enabled' => []]);
    }

    /**
     * @description Removes the temporary storage folder.
     * @return void
     */
    protected function tearDown(): void
    {
        File::deleteDirectory($this->storage);
        parent::tearDown();
    }

    /**
     * @description The bare domain: a Czech browser → /cs, an English one / a robot → /en, German
     *   (inactive) → English; temporary, varies by language, relative Location, no cookie.
     * @input GET / with Accept-Language 'cs-CZ,cs;q=0.9,en;q=0.8'; 'en-US'; none; 'de-DE';
     *   GET /?utm_source=news&utm_medium=email in Czech.
     * @output 302 /cs (Vary Accept-Language, no Set-Cookie); /en; /en; /en; the query kept:
     *   /cs?utm_medium=email&utm_source=news (normalized order).
     */
    public function test_root_redirects_to_the_language_of_the_visitor(): void
    {
        $czech = $this->get('/', ['Accept-Language' => 'cs-CZ,cs;q=0.9,en;q=0.8']);
        $czech->assertStatus(302);
        $this->assertSame('/cs', $czech->headers->get('Location'));
        $this->assertStringContainsString('Accept-Language', (string) $czech->headers->get('Vary'));
        $this->assertSame([], $czech->headers->getCookies());

        $this->assertSame('/en', $this->get('/', ['Accept-Language' => 'en-US'])->headers->get('Location'));
        $this->assertSame('/en', $this->get('/')->headers->get('Location'));
        $this->assertSame('/en', $this->get('/', ['Accept-Language' => 'de-DE'])->headers->get('Location'));
        $this->assertSame('/cs?utm_medium=email&utm_source=news',
            $this->get('/?utm_source=news&utm_medium=email', ['Accept-Language' => 'cs'])->headers->get('Location'));
    }

    /**
     * @description robots.txt: admin, sign-in and maintenance disallowed;
     *   the API is not (search engines render the pages with it); the sitemap address.
     * @input GET /robots.txt.
     * @output 200 text/plain with the Disallow lines, no 'Disallow: /api', Sitemap https://example.com/sitemap.xml.
     */
    public function test_robots(): void
    {
        $response = $this->get('/robots.txt')->assertOk();
        $this->assertStringStartsWith('text/plain', (string) $response->headers->get('Content-Type'));
        $text = $response->getContent();
        foreach (['User-agent: *', 'Disallow: /admin', 'Disallow: /auth/', 'Disallow: /*/maintenance',
            'Sitemap: https://example.com/sitemap.xml'] as $line) {
            $this->assertStringContainsString($line, $text);
        }
        $this->assertStringNotContainsString('Disallow: /api', $text);
    }

    /**
     * @description Sitemap: every web page in cs and en (not the inactive de), with hreflang
     *   alternates and x-default (en); the root without a slash; the pages of the
     *   second application.
     * @input both apps on.
     * @output loc /cs, /en, /cs/privacy-policy, /en/privacy-policy, /cs/second/page; hreflang cs / en /
     *   x-default → /en/privacy-policy; no /de/.
     */
    public function test_sitemap_lists_the_public_pages_in_every_language(): void
    {
        WebSiteSetting::create(['is_web_active' => true]);

        $response = $this->get('/sitemap.xml')->assertOk();
        $this->assertStringStartsWith('application/xml', (string) $response->headers->get('Content-Type'));
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $xml->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $xml->registerXPathNamespace('x', 'http://www.w3.org/1999/xhtml');
        $locs = array_map('strval', $xml->xpath('//s:url/s:loc'));

        foreach (['https://example.com/cs', 'https://example.com/en', 'https://example.com/cs/privacy-policy', 'https://example.com/en/privacy-policy',
            'https://example.com/cs/second/page'] as $expected) {
            $this->assertContains($expected, $locs);
        }
        foreach ($locs as $loc) {
            $this->assertStringNotContainsString('/de/', $loc);
        }

        $links = $xml->xpath("//s:url[s:loc='https://example.com/cs/privacy-policy']/x:link");
        $alternates = [];
        foreach ($links as $link) {
            $alternates[(string) $link['hreflang']] = (string) $link['href'];
        }
        $this->assertSame(['cs' => 'https://example.com/cs/privacy-policy', 'en' => 'https://example.com/en/privacy-policy',
            'x-default' => 'https://example.com/en/privacy-policy'], $alternates);
    }

    /**
     * @description An application in maintenance has no pages in the sitemap.
     * @input second application switched off; web on.
     * @output web pages listed; no /second/ address.
     */
    public function test_sitemap_skips_an_application_in_maintenance(): void
    {
        WebSiteSetting::create(['is_web_active' => true]);
        SecondTestApp::$active = false;
        $this->beforeApplicationDestroyed(function () {
            SecondTestApp::$active = true;
        });

        $content = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('<loc>https://example.com/cs/privacy-policy</loc>', $content);
        $this->assertStringNotContainsString('/second/', $content);
    }

    /**
     * @description A repository only in Czech has no language in its addresses: the proxy serves the
     *   home page itself, the sitemap lists every page once without hreflang, the maintenance page
     *   is disallowed under its own address; links of e-mails have no prefix either.
     * @input core_pages.languages off; GET /, /sitemap.xml, /robots.txt; PublicUrl::to('/privacy-policy', 'cz').
     * @output 404 without a redirect; loc /, /privacy-policy, /second/page each once, no /cs and no
     *   xhtml:link; 'Disallow: /maintenance'; https://example.com/privacy-policy.
     */
    public function test_addresses_of_a_repository_only_in_czech(): void
    {
        config(['core_pages.languages' => false]);
        WebSiteSetting::create(['is_web_active' => true]);

        $this->assertFalse($this->get('/')->assertNotFound()->headers->has('Location'));

        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        foreach (['/', '/privacy-policy', '/second/page'] as $path) {
            $this->assertSame(1, substr_count($sitemap, "<loc>https://example.com{$path}</loc>"), $path);
        }
        $this->assertStringNotContainsString('/cs', $sitemap);
        $this->assertStringNotContainsString('<xhtml:link', $sitemap);

        $robots = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertStringContainsString("Disallow: /maintenance\n", $robots);
        $this->assertStringNotContainsString('/*/', $robots);

        $this->assertSame('https://example.com/privacy-policy', PublicUrl::to('/privacy-policy', 'cz'));
    }
}
