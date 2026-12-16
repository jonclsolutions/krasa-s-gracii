<?php
/**
 * @file WebApp.php
 * @path app/Apps/Web/WebApp.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Manifest of the web application (public website, its texts, FAQ and media) -
 * everything the core needs to know about it. Registered in config/apps.php.
 * @dependencies AppManifest; WebBaseDataSeeder, WebRetentionSource, WebDashboardSource,
 *   WebNotificationSource, WebLog, WebContentLanguages (texts of a deleted language), CheckWebActive.
 */

namespace App\Apps\Web;

use App\Apps\Web\Console\DemoWebDataCommand;
use App\Apps\Web\Http\Middleware\CheckWebActive;
use App\Apps\Web\Services\WebDashboardSource;
use App\Apps\Web\Services\WebContentMissing;
use App\Apps\Web\Services\WebNotificationSource;
use App\Apps\Web\Services\WebRetentionSource;
use App\Apps\Web\Models\WebLog;
use App\Apps\Web\Models\WebSiteSetting;
use App\Support\Apps\AppAvailability;
use App\Support\Apps\AppManifest;
use App\Apps\Web\Support\WebContentLanguages;
use App\Apps\Web\Database\Seeders\WebBaseDataSeeder;

final class WebApp extends AppManifest
{
    /** @description See AppManifest::id(). */
    public function id(): string
    {
        return 'web';
    }

    /** @description See AppManifest::tabPermission(). */
    public function tabPermission(): string
    {
        return 'view-web';
    }

    /** @description See AppManifest::logModel(). */
    public function logModel(): string
    {
        return WebLog::class;
    }

    /**
     * @description See AppManifest::middlewareAliases(). `web.active` = the public website
     *   answers 503 while the web is in maintenance mode.
     */
    public function middlewareAliases(): array
    {
        return ['web.active' => CheckWebActive::class];
    }

    /** @description See AppManifest::baseDataSeeders(). */
    public function baseDataSeeders(): array
    {
        return [WebBaseDataSeeder::class];
    }

    /** @description See AppManifest::retentionSources(). */
    public function retentionSources(): array
    {
        return [WebRetentionSource::class];
    }

    /** @description See AppManifest::commands() - the demo data for a visual check (local installation only). */
    public function commands(): array
    {
        return [DemoWebDataCommand::class];
    }

    /** @description See AppManifest::dashboardSources() - the metrics and the attention of the dashboard. */
    public function dashboardSources(): array
    {
        return [WebDashboardSource::class];
    }

    /** @description See AppManifest::dashboardPermission(). */
    public function dashboardPermission(): ?string
    {
        return 'web-view-dashboard';
    }

    /** @description See AppManifest::notificationSources(). */
    public function notificationSources(): array
    {
        return [WebNotificationSource::class];
    }

    /** @description See AppManifest::availabilityModels() - the maintenance switch of the application. */
    public function availabilityModels(): array
    {
        return [WebSiteSetting::class];
    }

    /** @description See AppManifest::translationPermission(). */
    public function translationPermission(): ?string
    {
        return 'web-edit-website-update';
    }

    /**
     * @description Media of the website the admin may change (Texts of the website → Media, the
     *   visual editor) - see AppManifest::mediaSlots(). `default` = the asset the page shows
     *   without an upload (erp/src/assets); `width` × `height` = the shape of the place; `crop` =
     *   the part of an image of another shape the page keeps (the hero: its top).
     */
    public const MEDIA_SLOTS = [
        // a screenshot of the administration: lossless (sharp text), 2720 = the 1360 px frame on a 2x screen
        'home.hero' => ['type' => 'image', 'page' => 'home', 'width' => 1600, 'height' => 971, 'widths' => [800, 1600, 2720], 'crop' => 'top', 'lossless' => true, 'default' => 'assets/images/home/dashboard_sc_desktop-1600.webp'],
        // the frame of the story images is 3:4, at most 260 px wide (780 px = 3× for sharp phones)
        'home.story_1' => ['type' => 'image', 'page' => 'home', 'width' => 780, 'height' => 1040, 'widths' => [400, 780], 'default' => 'assets/images/home/graphs_1.png'],
        'home.story_2' => ['type' => 'image', 'page' => 'home', 'width' => 780, 'height' => 1040, 'widths' => [400, 780], 'default' => 'assets/images/home/stats_1.png'],
        'home.demo_video' => ['type' => 'video', 'page' => 'home', 'width' => 1280, 'height' => 720, 'default' => null],
        'services.main' => ['type' => 'image', 'page' => 'services', 'width' => 1600, 'height' => 700, 'widths' => [800, 1600], 'default' => 'assets/images/services/services-main.svg'],
        'services.card_1' => ['type' => 'image', 'page' => 'services', 'width' => 600, 'height' => 540, 'widths' => [600, 1200], 'default' => 'assets/images/services/services-card1.svg'],
        'services.card_2' => ['type' => 'image', 'page' => 'services', 'width' => 600, 'height' => 540, 'widths' => [600, 1200], 'default' => 'assets/images/services/services-card2.svg'],
        'services.card_3' => ['type' => 'image', 'page' => 'services', 'width' => 600, 'height' => 540, 'widths' => [600, 1200], 'default' => 'assets/images/services/services-card3.svg'],
        'services.card_4' => ['type' => 'image', 'page' => 'services', 'width' => 600, 'height' => 540, 'widths' => [600, 1200], 'default' => 'assets/images/services/services-card4.svg'],
        // About us: the picture beside "Kdo jsme" (4:3) - a plain yellow placeholder until a photo is uploaded
        'about.story' => ['type' => 'image', 'page' => 'about', 'width' => 1200, 'height' => 900, 'widths' => [600, 1200], 'default' => 'assets/images/about/about-story.svg'],
        // About us: one picture beside each of the 3 services of "Co děláme" (4:3, yellow placeholder)
        'about.service_1' => ['type' => 'image', 'page' => 'about', 'width' => 1200, 'height' => 900, 'widths' => [600, 1200], 'default' => 'assets/images/about/about-service.svg'],
        'about.service_2' => ['type' => 'image', 'page' => 'about', 'width' => 1200, 'height' => 900, 'widths' => [600, 1200], 'default' => 'assets/images/about/about-service.svg'],
        'about.service_3' => ['type' => 'image', 'page' => 'about', 'width' => 1200, 'height' => 900, 'widths' => [600, 1200], 'default' => 'assets/images/about/about-service.svg'],
    ];

    /** @description See AppManifest::mediaSlots(). */
    public function mediaSlots(): array
    {
        return self::MEDIA_SLOTS;
    }

    /** @description See AppManifest::mediaPermissions() - the permissions of the Texts of the website. */
    public function mediaPermissions(): ?array
    {
        return ['view' => 'web-edit-website-view', 'update' => 'web-edit-website-update'];
    }

    /**
     * @description See AppManifest::languageDeleted() - the texts of the FAQ (the page titles are
     *   removed by the core).
     */
    public function languageDeleted(string $code): void
    {
        WebContentLanguages::forget($code);
    }

    /**
     * @description See AppManifest::hiddenTextKeys() - the copyright line of the footer switched
     *   off on the texts page (WebSiteSetting.show_footer_copyright) is not counted as missing.
     * @return array<int, string>
     */
    public function hiddenTextKeys(): array
    {
        $settings = WebSiteSetting::query()->first();

        return $settings && !$settings->show_footer_copyright ? ['footer.copyright_text'] : [];
    }

    /** @description See AppManifest::contentMissing() - FAQ records missing a text in the language. */
    public function contentMissing(string $code): array
    {
        return array_filter(WebContentMissing::counts([$code]));
    }

    /** @description See AppManifest::servesSiteRoot() - the website is the home page of the domain. */
    public function servesSiteRoot(): bool
    {
        return true;
    }

    /**
     * @description See AppManifest::sitemapPaths() - the pages of the website (routes of
     *   erp/src/app/apps/web/public/web-public.routes.ts).
     * @return array<int, string>
     */
    public function sitemapPaths(): array
    {
        return ['/', '/services', '/about-us', '/faq', '/contact', '/privacy-policy', '/tos', '/cookies-policy'];
    }

    /** @description See AppManifest::availability() - the switch of the public web (web/settings). */
    public function availability(): AppAvailability
    {
        $settings = WebSiteSetting::query()->first();

        return new AppAvailability((bool) ($settings->is_web_active ?? true), $settings?->web_maintenance_message);
    }

    /**
     * @description See AppManifest::sensitivePermissions() - logs (IP addresses).
     * @return array<int, string>
     */
    public function sensitivePermissions(): array
    {
        return ['web-view-web-logs'];
    }
}
