<?php
/**
 * @file WebRetentionSource.php
 * @path app/Apps/Web/Services/WebRetentionSource.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Retention of the web application (GDPR Art. 5(1)(e)): the website collects no
 * records of visitors, only its audit log is deleted by the period of the logs (core). Registered
 * in WebApp::retentionSources().
 * @dependencies WebLog, RetentionSource.
 */

namespace App\Apps\Web\Services;

use App\Apps\Web\Models\WebLog;
use App\Services\Retention\RetentionSource;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

final class WebRetentionSource implements RetentionSource
{
    /** @description See RetentionSource::defaults() - no kind of data with its own period. */
    public function defaults(): array
    {
        return [];
    }

    /** @description See RetentionSource::purge(). */
    public function purge(string $key, Carbon $cutoff): int
    {
        throw new InvalidArgumentException("Unknown web retention key: {$key}");
    }

    /** @description See RetentionSource::auditLogModels(). */
    public function auditLogModels(): array
    {
        return [WebLog::class];
    }

    /** @description See RetentionSource::cleanUp(). */
    public function cleanUp(): array
    {
        return [];
    }
}
