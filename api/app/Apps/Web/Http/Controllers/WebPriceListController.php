<?php
/**
 * @file WebPriceListController.php
 * @path app/Apps/Web/Http/Controllers/WebPriceListController.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Price list of the public website: headings with their items and prices. The admin
 *   (web/edit-website, tab Ceník) reads and saves the whole list at once, the website reads it
 *   publicly.
 * @note Texts are plain texts of one language - tags are removed, the note keeps its line breaks.
 * @dependencies WebPriceCategory, WebPriceItem, ContentTree (saving), I18nText (cleaning), LogsActivity.
 */

namespace App\Apps\Web\Http\Controllers;

use App\Apps\Web\Models\WebLog;
use App\Apps\Web\Models\WebPriceCategory;
use App\Apps\Web\Models\WebPriceItem;
use App\Apps\Web\Support\ContentTree;
use App\Http\Controllers\Controller;
use App\Support\I18n\I18nText;
use App\Traits\LogsActivity;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @description GET / PUT web/price-list (admin), GET public/web/price-list.
 */
class WebPriceListController extends Controller
{
    use LogsActivity;

    /** @description Limits of one save (protection against oversized payloads). */
    private const MAX_CATEGORIES = 30;
    private const MAX_ITEMS_PER_CATEGORY = 100;

    /** @description Maximum characters (the columns of the tables). */
    private const MAX_CATEGORY_NAME = 120;
    private const MAX_NOTE = 1000;
    private const MAX_NAME = 200;
    private const MAX_PRICE = 60;

    /**
     * @description The whole price list for the admin.
     * @return JsonResponse { data: [{ id, name, note, items: [{ id, name, price }] }] }
     */
    public function index(): JsonResponse
    {
        return $this->respond($this->tree());
    }

    /**
     * @description Saves the whole price list: the sent order wins, the rows that were not sent are
     *   deleted (ContentTree). Every item needs a name and a price; a heading may be empty.
     * @param Request $request { categories: [{ id?, name?, note?, items: [{ id?, name, price }] }] }
     * @return JsonResponse The fresh list (as index()); 422 for an empty name / price or when an id does
     *   not exist any more.
     */
    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'categories'                 => ['present', 'array', 'max:' . self::MAX_CATEGORIES],
            'categories.*'               => ['array'],
            'categories.*.id'            => ['nullable', 'integer'],
            'categories.*.name'          => ['nullable', 'string', 'max:' . self::MAX_CATEGORY_NAME],
            'categories.*.note'          => ['nullable', 'string', 'max:' . self::MAX_NOTE],
            'categories.*.items'         => ['present', 'array', 'max:' . self::MAX_ITEMS_PER_CATEGORY],
            'categories.*.items.*.id'    => ['nullable', 'integer'],
            'categories.*.items.*.name'  => ['required', 'string', 'max:' . self::MAX_NAME, self::written()],
            'categories.*.items.*.price' => ['required', 'string', 'max:' . self::MAX_PRICE, self::written()],
        ]);

        $categories = $request->input('categories');
        $saved = ContentTree::save(
            WebPriceCategory::class,
            WebPriceItem::class,
            $categories,
            fn (array $row) => [
                'name' => self::clean($row['name'] ?? null, self::MAX_CATEGORY_NAME),
                'note' => self::clean($row['note'] ?? null, self::MAX_NOTE, true) ?: null,
            ],
            fn (array $row) => [
                'name'  => self::clean($row['name'], self::MAX_NAME),
                'price' => self::clean($row['price'], self::MAX_PRICE),
            ],
        );
        if (!$saved) {
            return response()->json(['message' => 'The price list was changed in the meantime. Reload the page.'], 422);
        }

        $items = array_sum(array_map(fn (array $category) => count($category['items']), $categories));
        $this->logAction($request, WebLog::class, 'update', 'Web', 'Updated the price list: ' . count($categories) . " categories, {$items} items", null, 'WebPriceList', ['categories']);

        return $this->respond($this->tree());
    }

    /**
     * @description The price list for the public website: only the categories with an item.
     * @return JsonResponse { data: [{ id, name, note, items: [{ id, name, price }] }] }
     */
    public function publicIndex(): JsonResponse
    {
        return $this->respond(array_values(array_filter($this->tree(), fn (array $category) => $category['items'] !== [])));
    }

    /**
     * @description Categories with their items in the order of the website.
     * @return array<int, array>
     */
    private function tree(): array
    {
        return WebPriceCategory::with('items')->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (WebPriceCategory $category) => [
                'id'    => $category->id,
                'name'  => $category->name,
                'note'  => $category->note,
                'items' => $category->items->map(fn (WebPriceItem $item) => $item->only(['id', 'name', 'price']))->all(),
            ])->all();
    }

    /**
     * @description Rule: something is left of the text after the cleaning (a tag alone is no text).
     * @return Closure
     */
    private static function written(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (self::clean($value, PHP_INT_MAX) === '') {
                $fail('validation.required')->translate();
            }
        };
    }

    /**
     * @description Plain text of one language: no tags, spaces collapsed.
     * @param mixed $value Text of the request.
     * @param int $max Maximum characters.
     * @param bool $multiline Keep the line breaks.
     * @return string '' for nothing.
     */
    private static function clean(mixed $value, int $max, bool $multiline = false): string
    {
        return I18nText::clean(['cz' => $value], $max, $multiline)['cz'] ?? '';
    }
}
