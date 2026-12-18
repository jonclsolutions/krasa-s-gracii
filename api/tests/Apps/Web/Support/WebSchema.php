<?php

/**
 * @file WebSchema.php
 * @path api/tests/Apps/Web/Support/WebSchema.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Test tables of the web application (SQLite mirror of its migrations):
 *   the audit log, the site settings, the FAQ, the price list, the references and the gallery.
 * @dependencies Tests\Support\TestSchema (audit log shape); run by TestSchema::create() while
 *   the application is in config/apps.php.
 */

namespace Tests\Apps\Web\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\Support\TestSchema;

/**
 * @description Creates the tables of the application in the test database.
 */
final class WebSchema
{
    /**
     * @description Creates every table of the application.
     * @return void
     */
    public static function create(): void
    {
        TestSchema::auditLog('web_logs');

        // FAQ (migration 2026_11_11_000000_create_web_faq).
        Schema::create('web_faq_categories', function (Blueprint $t) {
            \App\Support\Audit\Authorship::columns($t); // author of the record (issue #82)
            $t->id();
            $t->json('name_i18n')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('web_faq_items', function (Blueprint $t) {
            \App\Support\Audit\Authorship::columns($t); // author of the record (issue #82)
            $t->id();
            $t->foreignId('category_id')->constrained('web_faq_categories')->cascadeOnDelete();
            $t->json('question_i18n')->nullable();
            $t->json('answer_i18n')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        // Price list (migrations 2026_12_17_000001_create_web_price_list, 2026_12_18_000000_web_price_category_art).
        Schema::create('web_price_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120)->default('');
            $t->text('note')->nullable();
            $t->string('art', 20)->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            \App\Support\Audit\Authorship::columns($t);
        });

        Schema::create('web_price_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained('web_price_categories')->cascadeOnDelete();
            $t->string('name', 200);
            $t->string('price', 60);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            \App\Support\Audit\Authorship::columns($t);
        });

        // References (migration 2026_12_17_000003_create_web_references).
        Schema::create('web_references', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80);
            $t->string('detail', 120)->nullable();
            $t->text('text');
            $t->mediumText('photo')->nullable();
            $t->boolean('consent')->default(false);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            \App\Support\Audit\Authorship::columns($t);
        });

        // Photo gallery (migration 2026_12_17_000004_create_web_gallery).
        Schema::create('web_gallery_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('media_id')->unique()->constrained('core_media')->cascadeOnDelete();
            $t->string('caption', 150)->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            \App\Support\Audit\Authorship::columns($t);
        });

        Schema::create('web_site_settings', function (Blueprint $t) {
            $t->increments('id');
            $t->boolean('is_web_active')->default(true);
            $t->string('web_maintenance_message', 500)->nullable();
            $t->boolean('show_footer_copyright')->default(true);
            $t->timestamp('created_at')->nullable()->useCurrent();
            $t->timestamp('updated_at')->nullable()->useCurrent();
        });
    }
}
