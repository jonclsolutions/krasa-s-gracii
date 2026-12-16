<?php
/**
 * @file 2026_11_11_000000_create_web_faq.php
 * @path app/Apps/Web/Database/Migrations/2026_11_11_000000_create_web_faq.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description FAQ of the public website, managed in the administration (web/edit-website, tab
 *   FAQ), every text per language:
 *   - web_faq_categories - categories of the questions;
 *   - web_faq_items - questions with their answers.
 *   Both start empty - the content is written in the administration.
 * @note A database that has the tables already (a local copy from before) keeps them.
 * @note down() drops the tables with their content.
 * @dependencies none
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @description Creates the tables of the FAQ.
     * @return void
     */
    public function up(): void
    {
        if (Schema::hasTable('web_faq_categories')) {
            return;
        }

        Schema::create('web_faq_categories', function (Blueprint $table) {
            $table->id();
            $table->json('name_i18n')->nullable()->comment('Name per language code');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('web_faq_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('web_faq_categories')->cascadeOnDelete();
            $table->json('question_i18n')->nullable()->comment('Question per language code');
            $table->json('answer_i18n')->nullable()->comment('Answer per language code (plain text)');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * @description Drops the tables.
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('web_faq_items');
        Schema::dropIfExists('web_faq_categories');
    }
};
