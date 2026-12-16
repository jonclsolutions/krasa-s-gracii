<?php

/**
 * @file ListFilterTest.php
 * @path api/tests/Apps/Web/Feature/ListFilterTest.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Conditions of the filter builder (ListFilter, filter audit 2026-11-30) on the list of
 *   the web log: every declared field with every operator.
 * @dependencies
 * - Tests\TestCase, Tests\Support\ChecksListFilters.
 */

namespace Tests\Apps\Web\Feature;

use App\Apps\Web\Http\Controllers\WebLogController;
use Tests\Support\ChecksListFilters;
use Tests\TestCase;

/**
 * @description Conditions of the filter builder on the website lists.
 */
class ListFilterTest extends TestCase
{
    use ChecksListFilters;

    /**
     * @description Every field of the website lists with every operator answers 200; the fields of
     *   the admin pages are declared.
     * @input Sysadmin.
     * @output 200 for every field × operator.
     */
    public function test_every_field_of_the_web_lists(): void
    {
        $this->signIn($this->sysadmin());

        $this->assertEveryListCondition('/api/web/logs', WebLogController::class, ['id', 'event_type', 'user_plain', 'origin', 'created_at']);
    }
}
