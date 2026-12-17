<?php

/**
 * @file WebSupportTest.php
 * @path api/tests/Apps/Web/Unit/WebSupportTest.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of the web helpers called directly: the CheckWebActive maintenance
 *   middleware; what a new installation of the website starts with (maintenance, role of the owner).
 * @dependencies
 * - Tests\TestCase.
 */

namespace Tests\Apps\Web\Unit;

use App\Apps\Web\Http\Middleware\CheckWebActive;
use App\Apps\Web\Models\WebSiteSetting;
use App\Models\Core\CoreRole;
use Database\Seeders\BaseDataSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * @description CheckWebActive and the base data of the website.
 */
class WebSupportTest extends TestCase
{
    /**
     * @description Runs the maintenance middleware for one request.
     * @return Response
     */
    private function webActive(): Response
    {
        Cache::forget('site_setting_active_web');

        return (new CheckWebActive())->handle(Request::create('/api/x'), fn () => response()->json(['ok' => true]));
    }

    /**
     * @description The maintenance middleware lets requests through while the web is active
     *   (creating the default settings row when missing) and answers 503 with the configured
     *   or default message otherwise.
     * @input No settings row; web inactive with message 'Back at 10'; inactive without message.
     * @output 200 + row created; 503 'Back at 10'; 503 default message.
     */
    public function test_check_web_active(): void
    {
        $this->assertSame(200, $this->webActive()->getStatusCode());
        $this->assertTrue((bool) WebSiteSetting::findOrFail(1)->is_web_active);

        WebSiteSetting::whereKey(1)->update(['is_web_active' => false, 'web_maintenance_message' => 'Back at 10']);
        $response = $this->webActive();
        $this->assertSame(503, $response->getStatusCode());
        $this->assertSame(['message' => 'Back at 10'], $response->getData(true));

        WebSiteSetting::whereKey(1)->update(['web_maintenance_message' => null]);
        $this->assertSame('We apologize, the website is currently undergoing maintenance.', $this->webActive()->getData(true)['message']);
    }

    /**
     * @description A new installation starts in maintenance with a message, a development computer with
     *   the website on.
     * @input data/web_site_settings.php in the environments production and local.
     * @output off + message; on, no message.
     */
    public function test_website_of_a_new_installation(): void
    {
        $file = app_path('Apps/Web/Database/Seeders/data/web_site_settings.php');
        $this->app['env'] = 'production';
        $this->assertSame(['is_web_active' => false, 'web_maintenance_message' => 'Nový web právě připravujeme. Brzy tu najdete všechno důležité.'], require $file);
        $this->app['env'] = 'local';
        $this->assertSame(['is_web_active' => true, 'web_maintenance_message' => null], require $file);
    }

    /**
     * @description The role of the owner of the website: every permission of its list exists, nothing of
     *   accounts, roles, logs and security, always with 2FA; changed or deleted in the admin it stays so.
     * @input BaseDataSeeder; the role loses a permission, seeded again; the role deleted, seeded again.
     * @output 14 permissions with 2FA; 13 after the change; no role with that name after the deletion.
     */
    public function test_role_of_the_owner_of_the_website(): void
    {
        Storage::fake('public');
        $this->seed(BaseDataSeeder::class);
        $role = CoreRole::where('role_name', 'Správce webu')->firstOrFail();
        $keys = $role->permissions()->pluck('permission_key');
        $this->assertEqualsCanonicalizing((require app_path('Apps/Web/Database/Seeders/data/roles.php'))[0]['permission_keys'], $keys->all());
        $this->assertCount(14, $keys);
        $this->assertTrue($role->forces_2fa);
        $this->assertSame([], $keys->filter(fn (string $key) => preg_match('/administrators|logs|security|languages|deleted/', $key) === 1)->all());

        $role->permissions()->detach($role->permissions()->first()->id);
        $this->seed(BaseDataSeeder::class);
        $this->assertSame(13, $role->permissions()->count());

        $role->delete();
        $this->seed(BaseDataSeeder::class);
        $this->assertFalse(CoreRole::where('role_name', 'Správce webu')->exists());
    }
}
