<?php

/**
 * @file WebFixtures.php
 * @path api/tests/Apps/Web/Support/WebFixtures.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Test helpers of the web application: asserts on the web audit log; the shared helpers (files,
 *   captcha, broken mailer) come from CommonFixtures.
 * @dependencies
 * - App\Apps\Web\Models\*; Tests\Support\CommonFixtures.
 */

namespace Tests\Apps\Web\Support;

use App\Apps\Web\Models\WebLog;
use Tests\Support\CommonFixtures;

/**
 * @description Used by the tests in tests/Apps/Web (and by integration tests of the web log).
 */
trait WebFixtures
{
    use CommonFixtures;

    /**
     * @description Whether a web_logs row with the given event type exists.
     * @param string $eventType Event type, e.g. 'create'.
     * @param string|null $descriptionContains Optional fragment of the description.
     * @return void
     */
    protected function assertWebLog(string $eventType, ?string $descriptionContains = null): void
    {
        $query = WebLog::where('event_type', $eventType);
        if ($descriptionContains !== null) {
            $query->where('description', 'like', '%' . $descriptionContains . '%');
        }
        $this->assertTrue($query->exists(), "web_logs entry '{$eventType}'" . ($descriptionContains ? " containing '{$descriptionContains}'" : '') . ' not found.');
    }
}
