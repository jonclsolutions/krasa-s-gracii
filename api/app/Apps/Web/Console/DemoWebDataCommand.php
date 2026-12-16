<?php

/**
 * @file DemoWebDataCommand.php
 * @path app/Apps/Web/Console/DemoWebDataCommand.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Demo data of the web for a visual check on a LOCAL installation
 *   (`php artisan demo:web`): the web log of the last days - changes of the content (more on
 *   working days), now and then an error (one in the last hours). The rules of DemoDataCommand
 *   apply (local only, nothing on the public pages); the descriptions of the rows start with
 *   "[demo] ".
 * @usage php artisan demo:web [--days=180] [--remove]
 * @dependencies DemoDataCommand, WebLog.
 */

namespace App\Apps\Web\Console;

use App\Apps\Web\Models\WebLog;
use App\Console\Commands\Demo\DemoDataCommand;
use Illuminate\Support\Carbon;

class DemoWebDataCommand extends DemoDataCommand
{
    /** @var string */
    protected $signature = 'demo:web
        {--days=180 : How many days back the data reach (7-365)}
        {--remove : Only delete the demo data, write nothing}';

    /** @var string */
    protected $description = 'Fill the web with demo data for a visual check (local installation only)';

    /** @description Changes of the web log: [area, action] (only actions the area really has). */
    private const CHANGES = [
        ['Web', 'update'], ['Web', 'maintenance_status_changed'], ['Translation:web', 'update'],
    ];

    /** @description See DemoDataCommand::removeDemo(). */
    protected function removeDemo(): int
    {
        return WebLog::query()->where('description', 'like', '[demo] %')->delete();
    }

    /** @description See DemoDataCommand::writeDemo(). */
    protected function writeDemo(int $days): string
    {
        $authors = $this->authors() ?: ['system'];
        $logs = [];
        $this->dayLoop($days, function (Carbon $day, bool $weekend, float $growth, int $back) use ($authors, &$logs) {
            for ($i = 0, $n = $weekend ? mt_rand(0, 1) : mt_rand(1, 4); $i < $n; $i++) {
                [$module, $type] = $this->pick(self::CHANGES);
                $logs[] = $this->logRow($module, $type, "{$module} #" . mt_rand(1, 40) . " {$type}", $this->moment($day), $this->pick($authors));
            }
            if ($back === 0 || mt_rand(0, 11) === 0) {
                $logs[] = $this->logRow('Application', 'error', 'Mail delivery failed (timeout)', $back === 0 ? $this->past(now()->subHours(2)) : $this->moment($day, 0, 1439));
            }
        });

        return sprintf('%d log rows', $this->insertRows(WebLog::class, $logs));
    }
}
