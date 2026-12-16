<?php
/**
 * @file SecondTestFixtures.php
 * @path api/tests/Support/Apps/SecondTestFixtures.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Test helper: registers the second test application beside the installed ones and
 *   creates its records; with the shared helpers (attachments, files, captcha …) of CommonFixtures.
 * @usage `use SecondTestFixtures;` and `$this->useSecondApp()` in setUp().
 * @dependencies CommonFixtures, SecondTestApp, SecondTestRecord, AppRegistry
 */

namespace Tests\Support\Apps;

use App\Support\Apps\AppRegistry;
use Illuminate\Database\Eloquent\Relations\Relation;
use Tests\Support\CommonFixtures;

trait SecondTestFixtures
{
    use CommonFixtures;

    /**
     * @description Registers the second application after the installed ones (its morph aliases too - the
     *   service provider has read the registry already).
     * @return void
     */
    protected function useSecondApp(): void
    {
        config(['apps.apps' => [...config('apps.apps', []), SecondTestApp::class], 'apps.enabled' => []]);
        Relation::morphMap(AppRegistry::morphMap());
    }

    /**
     * @description Creates one record of the second application.
     * @param array<string, mixed> $attributes Column overrides.
     * @return SecondTestRecord
     */
    protected function secondRecord(array $attributes = []): SecondTestRecord
    {
        return SecondTestRecord::create(array_merge(['title' => 'Record', 'contact_email' => 'client@example.com', 'state' => 'new'], $attributes));
    }
}
