<?php
/**
 * @file 2026_12_17_000001_create_web_price_list.php
 * @path app/Apps/Web/Database/Migrations/2026_12_17_000001_create_web_price_list.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Price list of the public website, managed in the admin (web/edit-website, tab Ceník):
 *   - web_price_categories - headings with an optional note;
 *   - web_price_items - services with their prices.
 * @note Texts are plain columns, not per language: the website is only in Czech (decision of the owner
 *   2026-12-17). A price is a text (`1 000 Kč`, `od 500 Kč`) - nothing is calculated with it.
 * @note The first (sample) content comes from 2026_12_17_000002_web_default_price_list.
 */

use App\Support\Audit\Authorship;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @description Creates the tables of the price list.
     * @return void
     */
    public function up(): void
    {
        Schema::create('web_price_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->default('')->comment('Heading, may be empty');
            $table->text('note')->nullable()->comment('Plain text under the heading, line breaks kept');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            Authorship::columns($table);
        });

        Schema::create('web_price_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('web_price_categories')->cascadeOnDelete();
            $table->string('name', 200);
            $table->string('price', 60);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            Authorship::columns($table);
        });
    }

    /**
     * @description Drops the tables.
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('web_price_items');
        Schema::dropIfExists('web_price_categories');
    }
};
