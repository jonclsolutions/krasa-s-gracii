<?php
/**
 * @file 2026_12_18_000000_web_price_category_art.php
 * @path app/Apps/Web/Database/Migrations/2026_12_18_000000_web_price_category_art.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Drawing of a group of the price list (web_price_categories.art, one of
 *   WebPriceCategory::ARTS), chosen in the admin (web/edit-website, tab Ceník). The groups of the first
 *   content (Seeders/data/price_list.php) get theirs at once - found by the heading.
 * @note Written past the model: the author of the last change of a group stays.
 * @note A group with another heading has no drawing until the admin chooses one.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @description Adds the column and the drawings of the first content.
     * @return void
     */
    public function up(): void
    {
        Schema::table('web_price_categories', function (Blueprint $table) {
            $table->string('art', 20)->nullable()->after('note')->comment('Drawing beside the heading, null = none');
        });

        foreach (require __DIR__ . '/../Seeders/data/price_list.php' as $group) {
            DB::table('web_price_categories')->where('name', $group['name'])->update(['art' => $group['art']]);
        }
    }

    /**
     * @description Removes the column.
     * @return void
     */
    public function down(): void
    {
        Schema::table('web_price_categories', fn (Blueprint $table) => $table->dropColumn('art'));
    }
};
