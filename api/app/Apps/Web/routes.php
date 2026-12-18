<?php

/**
 * @file routes.php
 * @path app/Apps/Web/routes.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description API endpoints of the web application: the public website (status, FAQ, price list, references, gallery)
 *   and the administration (web/..., signed-in users with permissions). Loaded by routes/api.php inside
 *   the `api` prefix (AppManifest::routesFile()), so every path here is below /api.
 * @dependencies
 * - App\Apps\Web\Http\Controllers\*; core PageTitleController (browser titles of the web pages);
 *   middleware `web.active` (WebApp::middlewareAliases()), core `auth:sanctum`, `permission`.
 */

use App\Apps\Web\Http\Controllers\WebFaqController;
use App\Apps\Web\Http\Controllers\WebLogController;
use App\Apps\Web\Http\Controllers\WebPriceListController;
use App\Apps\Web\Http\Controllers\WebPublicController;
use App\Apps\Web\Http\Controllers\WebGalleryController;
use App\Apps\Web\Http\Controllers\WebReferenceController;
use App\Apps\Web\Http\Controllers\WebSiteSettingController;
use App\Http\Controllers\Api\Legal\PageTitleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PUBLIC WEB STATUS
|--------------------------------------------------------------------------
*/
// The shared per-IP bucket of the public reads (routes/api.php, VP-11).
Route::get('web/public/status', [WebPublicController::class, 'getStatus'])->middleware('throttle:600,1,public-read');

/*
|--------------------------------------------------------------------------
| PUBLIC FAQ, PRICE LIST, REFERENCES, GALLERY — content of the public website (edited in web/edit-website)
|--------------------------------------------------------------------------
*/
Route::prefix('public/web')->middleware(['web.active', 'throttle:60,1,public-web-content'])->group(function () {
    Route::get('faq', [WebFaqController::class, 'publicIndex']);
    Route::get('price-list', [WebPriceListController::class, 'publicIndex']);
    Route::get('references', [WebReferenceController::class, 'publicIndex']);
    Route::get('gallery', [WebGalleryController::class, 'index']);
});

// Photo of a reference (WebReference::photoUrl) - signed address only, so <img> needs no token.
Route::get('web/references/{id}/photo', [WebReferenceController::class, 'photo'])
    ->whereNumber('id')
    ->middleware(['signed:relative', 'throttle:1200,1,signed-files'])
    ->name('web.references.photo');

/*
|--------------------------------------------------------------------------
| ADMINISTRATION (signed-in users; every route checks its permission)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'throttle:300,1'])->group(function () {
    Route::prefix('web')->group(function () {

        // Browser titles of the web pages (web/edit-website).
        Route::get('/page-titles', [PageTitleController::class, 'index'])
            ->defaults('area', 'web')
            ->middleware('permission:web-edit-website-view');
        Route::put('/page-titles', [PageTitleController::class, 'update'])
            ->defaults('area', 'web')
            ->middleware('permission:web-edit-website-update');

        // FAQ of the public website (web/edit-website, tab FAQ).
        Route::get('/faq', [WebFaqController::class, 'index'])
            ->middleware('permission:web-edit-website-view');
        Route::put('/faq', [WebFaqController::class, 'update'])
            ->middleware('permission:web-edit-website-update');

        // Price list of the public website (web/edit-website, tab Ceník).
        Route::get('/price-list', [WebPriceListController::class, 'index'])
            ->middleware('permission:web-edit-website-view');
        Route::put('/price-list', [WebPriceListController::class, 'update'])
            ->middleware('permission:web-edit-website-update');

        // Photo gallery (web/edit-website, tab Galerie).
        Route::get('/gallery', [WebGalleryController::class, 'index'])
            ->middleware('permission:web-edit-website-view');
        Route::middleware('permission:web-edit-website-update')->group(function () {
            Route::post('/gallery', [WebGalleryController::class, 'store']);
            Route::put('/gallery', [WebGalleryController::class, 'update']);
            Route::delete('/gallery/{id}', [WebGalleryController::class, 'destroy'])->whereNumber('id');
        });

        // References of the customers (web/edit-website, tab Reference).
        Route::get('/references', [WebReferenceController::class, 'index'])
            ->middleware('permission:web-edit-website-view');
        Route::put('/references', [WebReferenceController::class, 'update'])
            ->middleware('permission:web-edit-website-update');

        Route::prefix('settings')->group(function () {
            Route::get('/', [WebSiteSettingController::class, 'show'])
                ->middleware('permission:web-set-maintenance-mode');
            Route::put('/', [WebSiteSettingController::class, 'update'])
                ->middleware('permission:web-set-maintenance-mode');
            // Footer of the public website (copyright line shown) - the texts page (web/edit-website).
            Route::get('/footer', [WebSiteSettingController::class, 'showFooter'])
                ->middleware('permission:web-edit-website-view');
            Route::put('/footer', [WebSiteSettingController::class, 'updateFooter'])
                ->middleware('permission:web-edit-website-update');
        });

        // web/logs
        Route::prefix('logs')->group(function () {
            Route::get('/',     [WebLogController::class, 'index'])
                ->middleware('permission:web-view-web-logs');
            Route::get('/{id}', [WebLogController::class, 'show'])
                ->middleware('permission:web-view-web-logs');
        });
    });
});
