<?php

/**
 * @file WebSupportTest.php
 * @path api/tests/Apps/Web/Unit/WebSupportTest.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of the web helpers called directly: the CheckWebActive maintenance
 *   middleware.
 * @dependencies
 * - Tests\TestCase.
 */

namespace Tests\Apps\Web\Unit;

use App\Apps\Web\Http\Middleware\CheckWebActive;
use App\Apps\Web\Models\WebSiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * @description App\Apps\Web\Http\Middleware\CheckWebActive.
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
}
