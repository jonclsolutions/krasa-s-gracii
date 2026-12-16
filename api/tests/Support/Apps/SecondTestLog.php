<?php
/**
 * @file SecondTestLog.php
 * @path api/tests/Support/Apps/SecondTestLog.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Audit log of the second test application (second_logs).
 * @dependencies AuditLog
 */

namespace Tests\Support\Apps;

use App\Models\Core\AuditLog;

final class SecondTestLog extends AuditLog
{
    /** @var string Table of the log. */
    protected $table = 'second_logs';
}
