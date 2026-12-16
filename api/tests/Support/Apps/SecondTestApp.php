<?php
/**
 * @file SecondTestApp.php
 * @path api/tests/Support/Apps/SecondTestApp.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Second application of the tests: this repository has only the web, which collects no
 *   records of visitors, but the core offers more to its applications - records with attachments
 *   and their files, retention, calendar reminders, unread notifications, upload profiles, own
 *   texts, languages, permissions, page titles and log, maintenance. This application uses all of
 *   it with one kind of record, so the rules of the core stay tested. Its public part can be
 *   switched off by `$active`.
 * @usage `config(['apps.apps' => [WebApp::class, SecondTestApp::class], 'apps.enabled' => []])`, or
 *   SecondTestFixtures::useSecondApp() for a test with its records. Its tables are created by
 *   TestSchema (SecondTestSchema) for every test.
 * @dependencies AppManifest, AppAvailability, AttachmentPolicy, SecondTestLog, SecondTestRecord,
 *   SecondTestSource
 */

namespace Tests\Support\Apps;

use App\Support\Apps\AppAvailability;
use App\Support\Apps\AppManifest;
use App\Support\History\HistoryType;
use App\Support\Uploads\AttachmentPolicy;

final class SecondTestApp extends AppManifest
{
    /** @description Permission that edits its texts and languages. */
    public const TEXTS_PERMISSION = 'second-texts-update';

    /** @description Permission to see its records. */
    public const RECORDS_PERMISSION = 'second-records-view';

    /** @description Upload profile of the attachments of its records. */
    public const UPLOAD_RECORD = 'second_record';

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

    /** @description See AppManifest::logModel(). */
    public function logModel(): string
    {
        return SecondTestLog::class;
    }

    /** @description See AppManifest::translationPermission(). */
    public function translationPermission(): ?string
    {
        return self::TEXTS_PERMISSION;
    }

    /** @description See AppManifest::historyModels(). */
    public function historyModels(): array
    {
        return ['second_record' => HistoryType::record(SecondTestRecord::class, self::RECORDS_PERMISSION)];
    }

    /** @description See AppManifest::retentionSources(). */
    public function retentionSources(): array
    {
        return [SecondTestSource::class];
    }

    /** @description See AppManifest::agendaSources(). */
    public function agendaSources(): array
    {
        return [SecondTestSource::class];
    }

    /** @description See AppManifest::notificationSources(). */
    public function notificationSources(): array
    {
        return [SecondTestSource::class];
    }

    /** @description See AppManifest::uploadProfiles(). */
    public function uploadProfiles(): array
    {
        return [self::UPLOAD_RECORD => [
            'extensions' => AttachmentPolicy::MATERIAL_EXTENSIONS, 'max_files' => 10, 'max_file_kb' => 20480, 'max_total_bytes' => 50 * 1024 * 1024,
        ]];
    }

    /** @description See AppManifest::uploadFolders(). */
    public function uploadFolders(): array
    {
        return ['second/records'];
    }

    /** @description See AppManifest::morphMap(). */
    public function morphMap(): array
    {
        return ['second_record' => SecondTestRecord::class];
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
