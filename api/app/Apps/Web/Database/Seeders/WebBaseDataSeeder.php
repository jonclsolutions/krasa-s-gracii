<?php
/**
 * @file WebBaseDataSeeder.php
 * @path app/Apps/Web/Database/Seeders/WebBaseDataSeeder.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Base data of the web (WebApp::baseDataSeeders(), run by
 *   BaseDataSeeder): the web permission keys incl. the tab permission `view-web`
 *   (data/permissions.php), the browser tab titles of the web pages (data/page_titles.php), the
 *   default row of the web settings (data/web_site_settings.php) and the role of the owner of the
 *   website (data/roles.php). The flag of Czech belongs to the central languages (BaseDataSeeder::DEFAULT_FLAG_PATH).
 * @note Idempotent and never destructive - only missing keys / titles / roles / the missing settings
 *   row are added.
 * @dependencies WebSiteSetting, CoreRole, CorePermission, ModuleBaseDataSeeder.
 */

namespace App\Apps\Web\Database\Seeders;

use App\Apps\Web\Models\WebSiteSetting;
use App\Models\Core\CorePermission;
use App\Models\Core\CoreRole;
use Database\Seeders\ModuleBaseDataSeeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class WebBaseDataSeeder extends ModuleBaseDataSeeder
{
    /** @description See ModuleBaseDataSeeder::moduleDir(). */
    protected static function moduleDir(): string
    {
        return __DIR__;
    }

    /** @description See ModuleBaseDataSeeder::run(). */
    public function run(): void
    {
        DB::transaction(function () {
            self::addPermissions(self::permissions());
            self::addPageTitles(self::data('page_titles'));
            if (!WebSiteSetting::query()->exists()) {
                WebSiteSetting::create(self::data('web_site_settings'));
            }
            self::addRoles(self::data('roles'));
        });
    }

    /**
     * @description Adds the missing roles with their permissions. A role changed or deleted (also in the
     *   trash) in the admin stays as it is - the seeder runs with every release.
     * @param array<int, array{role_name: string, description: string, forces_2fa: bool, permission_keys: array<int, string>}> $roles
     *   Rows of data/roles.php.
     * @return void
     */
    private static function addRoles(array $roles): void
    {
        foreach ($roles as $role) {
            if (CoreRole::withTrashed()->where('role_name', $role['role_name'])->exists()) {
                continue;
            }
            CoreRole::create(Arr::except($role, 'permission_keys'))
                ->permissions()->sync(CorePermission::whereIn('permission_key', $role['permission_keys'])->pluck('id')->all());
        }
    }
}
