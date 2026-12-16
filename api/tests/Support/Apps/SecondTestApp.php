<?php
/**
 * @file SecondTestApp.php
 * @path api/tests/Support/Apps/SecondTestApp.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Second application of the integration tests: this repository has only the web, but the
 *   rules between applications (own languages, texts, permissions, page titles, log, maintenance)
 *   need two. Its log is the core log, its public part can be switched off by `$active`.
 * @usage `config(['apps.apps' => [WebApp::class, SecondTestApp::class], 'apps.enabled' => []])`.
 * @dependencies AppManifest, AppAvailability, CoreLog
 */

namespace Tests\Support\Apps;

use App\Models\Core\CoreLog;
use App\Support\Apps\AppAvailability;
use App\Support\Apps\AppManifest;

final class SecondTestApp extends AppManifest
{
    /** @description Permission that edits its texts and languages. */
    public const TEXTS_PERMISSION = 'second-texts-update';

    /** @var bool State of its public part; a test that changes it sets it back. */
    public static bool $active = true;

    /** @description See AppManifest::id(). */
    public function id(): string
    {
        return 'second';
    }

    /** @description See AppManifest::tabPermission(). */
    public function tabPermission(): string
    {
        return 'view-second';
    }

    /** @description See AppManifest::logModel() - the core log (no table of its own). */
    public function logModel(): string
    {
        return CoreLog::class;
    }

    /** @description See AppManifest::translationPermission(). */
    public function translationPermission(): ?string
    {
        return self::TEXTS_PERMISSION;
    }

    /** @description See AppManifest::sitemapPaths(). */
    public function sitemapPaths(): array
    {
        return ['/second/page'];
    }

    /** @description See AppManifest::availability(). */
    public function availability(): AppAvailability
    {
        return new AppAvailability(self::$active, self::$active ? null : 'Moving');
    }
}
