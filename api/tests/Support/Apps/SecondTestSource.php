<?php
/**
 * @file SecondTestSource.php
 * @path api/tests/Support/Apps/SecondTestSource.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description What the second test application gives the core about its records: the reminder of
 *   the new ones in the calendar, their unread notification and their retention (730 days).
 * @dependencies AgendaSource, NotificationSource, RetentionSource, PurgesRecords, SecondTestRecord
 */

namespace Tests\Support\Apps;

use App\Services\Agenda\AgendaContext;
use App\Services\Agenda\AgendaSource;
use App\Services\Notifications\NotificationContext;
use App\Services\Notifications\NotificationSource;
use App\Services\Retention\PurgesRecords;
use App\Services\Retention\RetentionSource;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

final class SecondTestSource implements AgendaSource, NotificationSource, RetentionSource
{
    use PurgesRecords;

    /** @description See AgendaSource::permissions(). */
    public function permissions(): array
    {
        return [SecondTestApp::RECORDS_PERMISSION];
    }

    /** @description See AgendaSource::events() - nothing dated. */
    public function events(AgendaContext $agenda, Carbon $from, Carbon $to): array
    {
        return [];
    }

    /** @description See AgendaSource::reminders() - the records in the state `new`. */
    public function reminders(AgendaContext $agenda): array
    {
        return $agenda->can(SecondTestApp::RECORDS_PERMISSION)
            ? array_values(array_filter([$agenda->reminder('second_records_new', '/admin/second/records?preset=new', SecondTestRecord::where('state', 'new'))]))
            : [];
    }

    /** @description See NotificationSource::kinds() - the records created since the last look. */
    public function kinds(NotificationContext $context): array
    {
        return $context->can(SecondTestApp::RECORDS_PERMISSION)
            ? [$context->created('second_records', '/admin/second/records', SecondTestRecord::query())]
            : [];
    }

    /** @description See RetentionSource::defaults(). */
    public function defaults(): array
    {
        return ['second_records' => 730];
    }

    /** @description See RetentionSource::purge(). */
    public function purge(string $key, Carbon $cutoff): int
    {
        return $key === 'second_records'
            ? $this->purgeRecords(SecondTestRecord::withTrashed()->with('attachments')->where('updated_at', '<', $cutoff))
            : throw new InvalidArgumentException("Unknown retention key of the second application: {$key}");
    }

    /** @description See RetentionSource::auditLogModels(). */
    public function auditLogModels(): array
    {
        return [SecondTestLog::class];
    }

    /** @description See RetentionSource::cleanUp(). */
    public function cleanUp(): array
    {
        return [];
    }
}
