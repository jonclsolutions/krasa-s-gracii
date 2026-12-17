<?php
/**
 * @file 2026_12_17_000002_web_default_price_list.php
 * @path app/Apps/Web/Database/Migrations/2026_12_17_000002_web_default_price_list.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description First content of the price list (Seeders/data/price_list.php), so the section has
 *   something to edit. Only into a price list without an item - the items written by an admin are never
 *   touched.
 * @note A migration, not the base data seeder: the seeder runs with every release and would bring the
 *   items back after the owner of the website has deleted them.
 * @note down() leaves them - they cannot be told from the items of the admin any more.
 * @dependencies WebPriceCategory, WebPriceItem, ContentTree
 */

use App\Apps\Web\Models\WebPriceCategory;
use App\Apps\Web\Models\WebPriceItem;
use App\Apps\Web\Support\ContentTree;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Arr;

return new class extends Migration
{
    /**
     * @description Adds the groups with their items, unless the price list has an item. Groups without an
     *   item (the website does not show them) are replaced.
     * @return void
     */
    public function up(): void
    {
        if (WebPriceItem::query()->exists()) {
            return;
        }

        ContentTree::save(
            WebPriceCategory::class,
            WebPriceItem::class,
            require __DIR__ . '/../Seeders/data/price_list.php',
            fn (array $row) => Arr::only($row, ['name', 'note']),
            fn (array $row) => Arr::only($row, ['name', 'price']),
        );
    }

    /**
     * @description Nothing (see the note of the file).
     * @return void
     */
    public function down(): void {}
};
