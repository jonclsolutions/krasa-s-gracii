<?php
/**
 * @file ContentTree.php
 * @path app/Apps/Web/Support/ContentTree.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Saving of the content of the website kept as categories with their items (the FAQ, the
 *   price list) or as a plain list (the references): the admin sends the whole content at once, so the sent order wins, rows with an id
 *   are updated, rows without one created and the ones that were not sent deleted. An item may move
 *   to another category.
 * @note Both models have `sort_order`, the item `category_id`; the controller validates the request
 *   and says only which columns the texts of a row become.
 */

namespace App\Apps\Web\Support;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class ContentTree
{
    /**
     * @description Saves the whole content in one transaction.
     * @param class-string<Model> $categoryModel Model of a category.
     * @param class-string<Model> $itemModel Model of an item.
     * @param array<int, array> $categories Validated rows `{ id?, items: [{ id?, … }], … }`.
     * @param Closure(array): array<string, mixed> $categoryColumns Text columns of a category row.
     * @param Closure(array): array<string, mixed> $itemColumns Text columns of an item row.
     * @return bool false = nothing saved: a sent id does not exist (any more) or is sent twice - the
     *   admin page works with stale data.
     */
    public static function save(string $categoryModel, string $itemModel, array $categories, Closure $categoryColumns, Closure $itemColumns): bool
    {
        $categories = array_values($categories);
        $categoryIds = self::ids($categories);
        $itemIds = self::ids(array_merge(...array_map(fn (array $category) => array_values($category['items']), $categories)));
        if (!self::exist($categoryModel, $categoryIds) || !self::exist($itemModel, $itemIds)) {
            return false;
        }

        DB::transaction(function () use ($categoryModel, $itemModel, $categories, $categoryColumns, $itemColumns, $categoryIds, $itemIds) {
            $itemModel::whereNotIn('id', $itemIds)->delete();
            $kept = $categoryIds;
            foreach ($categories as $position => $row) {
                $category = $categoryModel::findOrNew($row['id'] ?? null);
                $category->fill($categoryColumns($row) + ['sort_order' => $position])->save();
                foreach (array_values($row['items']) as $itemPosition => $itemRow) {
                    $itemModel::findOrNew($itemRow['id'] ?? null)
                        ->fill($itemColumns($itemRow) + ['category_id' => $category->id, 'sort_order' => $itemPosition])
                        ->save();
                }
                $kept[] = $category->id;
            }
            // Last: an item moved out of a deleted category is already in its new one.
            $categoryModel::whereNotIn('id', $kept)->delete();
        });

        return true;
    }

    /**
     * @description Saves a list without categories the same way.
     * @param class-string<Model> $model Model of a row (with `sort_order`).
     * @param array<int, array> $rows Validated rows `{ id?, … }`.
     * @param Closure(array): array<string, mixed> $columns Columns of a row.
     * @return bool false = nothing saved (stale ids, as in save()).
     */
    public static function saveList(string $model, array $rows, Closure $columns): bool
    {
        $rows = array_values($rows);
        $ids = self::ids($rows);
        if (!self::exist($model, $ids)) {
            return false;
        }

        DB::transaction(function () use ($model, $rows, $columns, $ids) {
            $model::whereNotIn('id', $ids)->delete();
            foreach ($rows as $position => $row) {
                $model::findOrNew($row['id'] ?? null)->fill($columns($row) + ['sort_order' => $position])->save();
            }
        });

        return true;
    }

    /**
     * @description Ids of the rows that already exist (a new row has none).
     * @param array<int, array> $rows Rows of the request.
     * @return array<int, int>
     */
    private static function ids(array $rows): array
    {
        return array_map('intval', array_values(array_filter(array_column($rows, 'id'), fn ($id) => $id !== null)));
    }

    /**
     * @description Whether every id exists and is sent once.
     * @param class-string<Model> $model Model of the rows.
     * @param array<int, int> $ids Sent ids.
     * @return bool
     */
    private static function exist(string $model, array $ids): bool
    {
        return count($ids) === count(array_unique($ids)) && $model::whereIn('id', $ids)->count() === count($ids);
    }
}
