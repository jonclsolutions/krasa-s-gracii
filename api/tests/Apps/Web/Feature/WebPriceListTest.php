<?php

/**
 * @file WebPriceListTest.php
 * @path api/tests/Apps/Web/Feature/WebPriceListTest.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Feature tests of the price list of the public website: the tables of its migration, the
 *   first content of a new installation, the admin API (web/price-list - permissions web-edit-website-view / -update, the whole list saved at
 *   once, empty names and prices and stale ids refused) and the public API (public/web/price-list).
 * @dependencies
 * - Tests\TestCase (RefreshDatabase + InteractsWithAccounts).
 */

namespace Tests\Apps\Web\Feature;

use App\Apps\Web\Models\WebLog;
use App\Apps\Web\Models\WebPriceCategory;
use App\Apps\Web\Models\WebPriceItem;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * @description GET / PUT /api/web/price-list; GET /api/public/web/price-list.
 */
class WebPriceListTest extends TestCase
{
    /**
     * @description A price list of two headings, the second one without an item.
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $makeUp = WebPriceCategory::create(['name' => 'Líčení', 'art' => 'lashes', 'sort_order' => 0]);
        WebPriceItem::create(['category_id' => $makeUp->id, 'name' => 'Večerní', 'price' => '1 590 Kč', 'sort_order' => 1]);
        WebPriceItem::create(['category_id' => $makeUp->id, 'name' => 'Denní', 'price' => '1 000 Kč', 'sort_order' => 0]);
        WebPriceCategory::create(['name' => 'Kurz', 'note' => 'Připravujeme', 'sort_order' => 1]);
    }

    /**
     * @description The migration drops and creates the empty tables; deleting a heading deletes its items.
     * @input delete the first heading; down(); up().
     * @output no item left; tables gone; tables back and empty.
     */
    public function test_migration_creates_the_empty_tables(): void
    {
        WebPriceCategory::where('name', 'Líčení')->delete();
        $this->assertSame(0, WebPriceItem::count());

        $migration = require app_path('Apps/Web/Database/Migrations/2026_12_17_000001_create_web_price_list.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('web_price_categories') || Schema::hasTable('web_price_items'));
        $migration->up();
        $this->assertSame([0, 0], [WebPriceCategory::count(), WebPriceItem::count()]);
        $this->assertTrue(Schema::hasColumns('web_price_items', ['name', 'price', 'created_by_type', 'updated_by_at']));
    }

    /**
     * @description The first content comes only into a price list without an item, complete and in its
     *   order, with everything the admin asks for; the groups without an item are replaced.
     * @input up() with the list of the test; after deleting its items; again; down().
     * @output unchanged; 3 groups with 8 items the admin API accepts as they are; no more; kept.
     */
    public function test_first_content_of_a_new_installation(): void
    {
        $migration = require app_path('Apps/Web/Database/Migrations/2026_12_17_000002_web_default_price_list.php');
        $migration->up();
        $this->assertSame([2, 2], [WebPriceCategory::count(), WebPriceItem::count()]);

        WebPriceItem::query()->delete();
        $migration->up();
        $migration->up();
        $migration->down();
        $this->assertSame([3, 8], [WebPriceCategory::count(), WebPriceItem::count()]);

        $this->signIn($this->userWith(['web-edit-website-view', 'web-edit-website-update']));
        $list = $this->getJson('/api/web/price-list')->assertOk()->json('data');
        $this->assertSame(['Péče o pleť', 'Líčení', 'Kurz líčení'], array_column($list, 'name'));
        $this->putJson('/api/web/price-list', ['categories' => $list])->assertOk()->assertExactJson(['data' => $list]);
    }

    /**
     * @description The migration of the drawings: the groups of the first content get theirs, another group
     *   none; the author of the last change stays.
     * @input down(); up() with the groups Líčení (a name of the first content) and Kurz (not one).
     * @output no column; make_up and null; updated_at as before.
     */
    public function test_migration_adds_the_drawings(): void
    {
        $changed = WebPriceCategory::pluck('updated_at', 'name')->all();
        $migration = require app_path('Apps/Web/Database/Migrations/2026_12_18_000000_web_price_category_art.php');
        $migration->down();
        $this->assertFalse(Schema::hasColumn('web_price_categories', 'art'));

        $migration->up();
        $this->assertSame(['Kurz' => null, 'Líčení' => 'make_up'], WebPriceCategory::orderBy('name')->pluck('art', 'name')->all());
        $this->assertEquals($changed, WebPriceCategory::pluck('updated_at', 'name')->all());
    }

    /**
     * @description The public API: the headings with their items in the order of the admin; a heading
     *   without an item is left out.
     * @input GET public/web/price-list.
     * @output Líčení with its drawing, Denní, Večerní; no Kurz.
     */
    public function test_public_price_list(): void
    {
        $list = $this->getJson('/api/public/web/price-list')->assertOk()->json('data');

        $this->assertSame(['Líčení'], array_column($list, 'name'));
        $this->assertSame([null, 'lashes'], [$list[0]['note'], $list[0]['art']]);
        $this->assertSame([['Denní', '1 000 Kč'], ['Večerní', '1 590 Kč']], array_map(fn ($item) => [$item['name'], $item['price']], $list[0]['items']));
    }

    /**
     * @description The admin API needs web-edit-website-view to read and -update to save.
     * @input Account without permissions; account with view only.
     * @output 403; view: GET 200 with both headings, PUT 403.
     */
    public function test_admin_api_needs_the_edit_website_permissions(): void
    {
        $this->signIn($this->user());
        $this->getJson('/api/web/price-list')->assertForbidden();

        $this->signIn($this->userWith(['web-edit-website-view']));
        $this->getJson('/api/web/price-list')->assertOk()->assertJsonCount(2, 'data');
        $this->putJson('/api/web/price-list', ['categories' => []])->assertForbidden();
    }

    /**
     * @description Saving the whole list: the sent order wins, an item moves to another heading, the
     *   rest is deleted; the texts are cleaned (tags, spaces), the note keeps its lines; a heading may be
     *   empty; an empty list deletes everything.
     * @input Kurz first with the moved item Denní and a new one; a group without a heading; then [].
     * @output the tree in the sent order with the kept ids; log entry; then nothing.
     */
    public function test_saves_the_whole_price_list(): void
    {
        $this->signIn($this->userWith(['web-edit-website-view', 'web-edit-website-update']));
        $course = WebPriceCategory::where('name', 'Kurz')->first();
        $moved = WebPriceItem::where('name', 'Denní')->first();

        $data = $this->putJson('/api/web/price-list', ['categories' => [
            ['id' => $course->id, 'name' => ' Kurz  <b>líčení</b> ', 'note' => "Co vás čeká:\r\n- ukázka", 'art' => 'course', 'items' => [
                ['id' => $moved->id, 'name' => 'Denní', 'price' => '1000'],
                ['name' => '2 osoby', 'price' => ' 1 780  Kč'],
            ]],
            ['name' => '', 'note' => '', 'items' => [['name' => 'Zkouška', 'price' => 'od 500 Kč']]],
        ]])->assertOk()->json('data');

        $this->assertSame([[$course->id, 'Kurz líčení', "Co vás čeká:\n- ukázka"], ['', null]], [[$data[0]['id'], $data[0]['name'], $data[0]['note']], [$data[1]['name'], $data[1]['note']]]);
        $this->assertSame([$moved->id, 'Denní', '1000'], array_values($data[0]['items'][0]));
        $this->assertSame(['course', null], array_column($data, 'art'));
        $this->assertSame('1 780 Kč', $data[0]['items'][1]['price']);
        $this->assertSame([2, 3], [WebPriceCategory::count(), WebPriceItem::count()]);
        $this->assertTrue(WebLog::where('description', 'Updated the price list: 2 categories, 3 items')->exists());
        $this->assertSame($course->id, $moved->fresh()->category_id);

        $this->putJson('/api/web/price-list', ['categories' => []])->assertOk()->assertExactJson(['data' => []]);
        $this->assertSame([0, 0], [WebPriceCategory::count(), WebPriceItem::count()]);
    }

    /**
     * @description An item without a name or a price (also only a tag) is refused with the Czech name of
     *   the field, so is a drawing the website does not have; ids that do not exist or come twice mean
     *   stale data. Nothing changes.
     * @input empty price; name '<b></b>'; drawing 'cat'; unknown heading; the same item twice.
     * @output 422 each; the list as before.
     */
    public function test_refuses_empty_items_and_stale_ids(): void
    {
        app()->setLocale('cs');
        $this->signIn($this->userWith(['web-edit-website-update']));
        $save = fn (array $items, ?int $id = null) => $this->putJson('/api/web/price-list', ['categories' => [['id' => $id, 'name' => 'A', 'items' => $items]]])->assertStatus(422);
        $item = WebPriceItem::first();
        $row = ['id' => $item->id, 'name' => 'A', 'price' => '1'];

        $this->assertStringContainsString('Cena', $save([['name' => 'A', 'price' => '']])->json('errors')['categories.0.items.0.price'][0]);
        $this->assertStringContainsString('Název položky', $save([['name' => '<b></b>', 'price' => '1']])->json('errors')['categories.0.items.0.name'][0]);
        $this->putJson('/api/web/price-list', ['categories' => [['art' => 'cat', 'items' => []]]])->assertStatus(422)->assertJsonValidationErrors(['categories.0.art' => 'Kresba']);
        $this->assertSame('Ceník mezitím změnil někdo jiný. Načtěte stránku znovu.', $save([], 99999)->json('message'));
        $save([$row, $row]);
        $this->assertSame([2, 2], [WebPriceCategory::count(), WebPriceItem::count()]);
    }
}
