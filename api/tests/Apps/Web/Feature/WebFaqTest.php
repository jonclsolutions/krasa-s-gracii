<?php

/**
 * @file WebFaqTest.php
 * @path api/tests/Apps/Web/Feature/WebFaqTest.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Feature tests of the FAQ of the public website: the tables of its migration, the
 *   first questions of a new installation, the admin
 *   API (web/faq - permissions web-edit-website-view / -update, the whole content saved at once:
 *   create / update / delete / reorder, clean-up of the texts per language, stale ids refused) and
 *   the public API (public/web/faq - the order of the admin, empty languages left out).
 * @dependencies
 * - Tests\TestCase (RefreshDatabase + InteractsWithAccounts).
 */

namespace Tests\Apps\Web\Feature;

use App\Apps\Web\Models\WebFaqCategory;
use App\Apps\Web\Models\WebFaqItem;
use App\Apps\Web\Services\WebContentMissing;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * @description GET / PUT /api/web/faq; GET /api/public/web/faq.
 */
class WebFaqTest extends TestCase
{
    /** @var string Temporary storage directory of the test. */
    private string $storage;

    /**
     * @description Removes the temporary storage.
     * @return void
     */
    protected function tearDown(): void
    {
        \Illuminate\Support\Facades\File::deleteDirectory($this->storage);
        parent::tearDown();
    }

    /**
     * @description Own storage with the languages of the web and a FAQ of two categories.
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        // Own storage with the web languages cz + en (never the storage of the repository); Slovak
        // is a central language the web does not offer yet.
        $this->storage = sys_get_temp_dir() . '/faq-test-' . bin2hex(random_bytes(6));
        mkdir($this->storage . '/app/public/translations/web', 0777, true);
        file_put_contents($this->storage . '/app/public/translations/languages.json', json_encode([
            'languages' => [
                ['code' => 'cz', 'name' => 'Čeština'], ['code' => 'en', 'name' => 'English'],
                ['code' => 'de', 'name' => 'Deutsch'], ['code' => 'sk', 'name' => 'Slovenčina'],
            ],
            'modules' => [
                'web'  => [['code' => 'cz', 'active' => true], ['code' => 'en', 'active' => true]],
                'second' => [['code' => 'de', 'active' => true]],
            ],
        ]));
        file_put_contents($this->storage . '/app/public/translations/web/en.json', '{}');
        $this->app->useStoragePath($this->storage);

        foreach (['Obecné' => ['Čím se zabýváte?', 'Kde vás najdu?'], 'Služby' => ['Co nabízíte?']] as $name => $questions) {
            $category = WebFaqCategory::create(['name_i18n' => ['cz' => $name], 'sort_order' => WebFaqCategory::count()]);
            foreach ($questions as $index => $question) {
                WebFaqItem::create(['category_id' => $category->id, 'question_i18n' => ['cz' => $question], 'answer_i18n' => ['cz' => 'Odpověď'], 'sort_order' => $index]);
            }
        }
    }

    /**
     * @description The first questions come only into a FAQ without a question, complete and in their
     *   order; an empty category does not stop them and stays.
     * @input up() with the FAQ of the test; with one empty category left; again; down().
     * @output unchanged; a second category with 6 questions, every text filled, visible on the website; no
     *   more; kept.
     */
    public function test_first_questions_of_a_new_installation(): void
    {
        $migration = require app_path('Apps/Web/Database/Migrations/2026_12_17_000000_web_default_faq.php');
        $migration->up();
        $this->assertSame([2, 3], [WebFaqCategory::count(), WebFaqItem::count()]);

        WebFaqCategory::query()->delete();
        $empty = WebFaqCategory::create(['name_i18n' => ['cz' => 'Prázdná'], 'sort_order' => 0]);
        $migration->up();
        $migration->up();
        $migration->down();
        $this->assertTrue(WebFaqCategory::whereKey($empty->id)->exists());
        $this->assertSame([2, 6], [WebFaqCategory::count(), WebFaqItem::count()]);

        $items = $this->getJson('/api/public/web/faq')->assertOk()->json('data.1.items');
        $this->assertSame('Pro koho je Krása s grácií?', $items[0]['question']['cz']);
        $this->assertSame('Jak si domluvím termín?', $items[5]['question']['cz']);
        foreach ($items as $item) {
            $this->assertNotEmpty($item['answer']['cz']);
        }
        $this->assertSame(0, WebFaqItem::whereNull('created_by_type')->count());
    }

    /**
     * @description The migration creates the empty tables and leaves existing ones (with their
     *   content) alone.
     * @input up() with the tables filled; down(); up().
     * @output content kept; tables gone; tables back and empty.
     */
    public function test_migration_creates_the_empty_tables(): void
    {
        $migration = require app_path('Apps/Web/Database/Migrations/2026_11_11_000000_create_web_faq.php');
        $migration->up();
        $this->assertSame(3, WebFaqItem::count());

        $migration->down();
        $this->assertFalse(Schema::hasTable('web_faq_categories') || Schema::hasTable('web_faq_items'));
        $migration->up();
        $this->assertSame([0, 0], [WebFaqCategory::count(), WebFaqItem::count()]);
    }

    /**
     * @description The public API: categories with their questions in the order of the admin, only
     *   the written languages.
     * @input GET public/web/faq.
     * @output Categories Obecné, Služby; the first question and its answer; 2 questions in
     *   the first one.
     */
    public function test_public_faq(): void
    {
        $faq = $this->getJson('/api/public/web/faq')->assertOk()->json('data');

        $this->assertSame(['Obecné', 'Služby'], array_column(array_column($faq, 'name'), 'cz'));
        $this->assertSame([['cz' => 'Čím se zabýváte?'], ['cz' => 'Odpověď']], [$faq[0]['items'][0]['question'], $faq[0]['items'][0]['answer']]);
        $this->assertCount(2, $faq[0]['items']);
    }

    /**
     * @description The admin API needs web-edit-website-view to read and -update to save.
     * @input Account without permissions; account with view only.
     * @output 403 / 403; view: GET 200, PUT 403.
     */
    public function test_admin_api_needs_the_edit_website_permissions(): void
    {
        $this->signIn($this->user());
        $this->getJson('/api/web/faq')->assertForbidden();

        $this->signIn($this->userWith(['web-edit-website-view']));
        $this->getJson('/api/web/faq')->assertOk();
        $this->putJson('/api/web/faq', ['categories' => []])->assertForbidden();
    }

    /**
     * @description Saving the FAQ: the sent order wins, existing rows are updated, new ones
     *   created, missing ones deleted; a question may move to another category; texts are cleaned
     *   (tags removed, invalid language codes and empty texts dropped, line breaks of the answer
     *   kept, single-line texts collapsed).
     * @input Keep category 2 (renamed) with the first question of category 1 moved into it and a
     *   new one; a new category first; everything else left out.
     * @output Order [new, kept]; kept id unchanged; moved question in the kept category; 2
     *   categories / 3 questions left; cleaned texts; log entry.
     */
    public function test_saves_the_whole_faq(): void
    {
        $this->signIn($this->userWith(['web-edit-website-view', 'web-edit-website-update']));
        [$first, $second] = WebFaqCategory::orderBy('sort_order')->take(2)->get()->all();
        $moved = $first->items()->first();

        $data = $this->putJson('/api/web/faq', ['categories' => [
            ['name_i18n' => ['cz' => '  Nová   <b>kategorie</b> ', 'en' => '', 'BAD CODE' => 'x'], 'items' => [
                ['question_i18n' => ['cz' => 'Otázka?'], 'answer_i18n' => ['cz' => "Řádek 1\r\n• bod\n\n\n\nkonec", 'en' => 'Line']],
            ]],
            ['id' => $second->id, 'name_i18n' => ['cz' => 'Vývoj 2'], 'items' => [
                ['id' => $moved->id, 'question_i18n' => ['cz' => 'Přesunutá'], 'answer_i18n' => ['cz' => 'A']],
                ['question_i18n' => [], 'answer_i18n' => []],
            ]],
        ]])->assertOk()->json('data');

        $this->assertSame(['Nová kategorie', 'Vývoj 2'], array_column(array_column($data, 'name_i18n'), 'cz'));
        $this->assertSame(['cz' => 'Nová kategorie'], $data[0]['name_i18n']);
        $this->assertSame(['cz' => "Řádek 1\n• bod\n\nkonec", 'en' => 'Line'], $data[0]['items'][0]['answer_i18n']);
        $this->assertSame($second->id, $data[1]['id']);
        $this->assertSame([$moved->id], [$data[1]['items'][0]['id']]);
        $this->assertSame([], $data[1]['items'][1]['question_i18n']);
        $this->assertSame([2, 3], [WebFaqCategory::count(), WebFaqItem::count()]);
        $this->assertCoreLogLike('Updated the FAQ: 2 categories, 3 questions');
    }

    /**
     * @description Stale data is refused: an id that does not exist, or one question sent twice.
     * @input Unknown category id; the same question id in two categories.
     * @output 422 both; nothing changed.
     */
    public function test_faq_refuses_stale_ids(): void
    {
        $this->signIn($this->userWith(['web-edit-website-update']));
        $item = WebFaqItem::first();

        $this->putJson('/api/web/faq', ['categories' => [['id' => 99999, 'name_i18n' => [], 'items' => []]]])->assertStatus(422);
        $this->putJson('/api/web/faq', ['categories' => [
            ['name_i18n' => [], 'items' => [['id' => $item->id, 'question_i18n' => [], 'answer_i18n' => []]]],
            ['name_i18n' => [], 'items' => [['id' => $item->id, 'question_i18n' => [], 'answer_i18n' => []]]],
        ]])->assertStatus(422);
        $this->assertSame(3, WebFaqItem::count());
    }

    /**
     * @description Texts are stored only in the languages of the web module: a language of another
     *   module or one deleted meanwhile (an admin page opened before) is dropped.
     * @input Category name in cz, en, de (a language of another module) and fr (unknown).
     * @output name_i18n { cz, en }.
     */
    public function test_keeps_only_the_web_languages(): void
    {
        $this->signIn($this->userWith(['web-edit-website-update']));

        $data = $this->putJson('/api/web/faq', ['categories' => [
            ['name_i18n' => ['cz' => 'A', 'en' => 'B', 'de' => 'C', 'fr' => 'D'], 'items' => []],
        ]])->assertOk()->json('data');

        $this->assertSame(['cz' => 'A', 'en' => 'B'], $data[0]['name_i18n']);
    }

    /**
     * @description Deleting a web language deletes its texts of the FAQ (nothing of a
     *   language that no longer exists stays on the server); a language left out of the language
     *   list too.
     * @input English texts in a category and a question; DELETE languages/web/en;
     *   then 'sk' added to the language list, an 'sk' text, the list saved without 'sk'.
     * @output No 'en' key anywhere, Czech texts kept; then no 'sk' key.
     */
    public function test_deleting_a_language_deletes_its_texts(): void
    {
        $this->signIn($this->userWith(['web-edit-website-view', 'web-edit-website-update']));
        $category = WebFaqCategory::first();
        $category->update(['name_i18n' => ['cz' => 'Obecné', 'en' => 'General']]);
        $item = $category->items()->first();
        $item->update(['question_i18n' => ['cz' => 'Q', 'en' => 'Q EN'], 'answer_i18n' => ['en' => 'A EN']]);

        $this->deleteJson('/api/languages/web/en')->assertNoContent();

        $this->assertSame(['cz' => 'Obecné'], $category->fresh()->name_i18n);
        $this->assertSame(['cz' => 'Q'], $item->fresh()->question_i18n);
        $this->assertSame([], $item->fresh()->answer_i18n);

        // a new language is added switched off (it can be switched on only complete)
        $list = fn (array $codes) => ['languages' => json_encode(array_map(fn ($code) => ['code' => $code, 'name' => $code, 'active' => $code === 'cz'], $codes))];
        $this->post('/api/languages/web', $list(['cz', 'sk']))->assertNoContent();
        $category->update(['name_i18n' => ['cz' => 'Obecné', 'sk' => 'Všeobecné']]);
        $this->post('/api/languages/web', $list(['cz']))->assertNoContent();
        $this->assertSame(['cz' => 'Obecné'], $category->fresh()->name_i18n);
    }

    /**
     * @description The content of the website counts in what a language lacks (it can be switched
     *   on only complete): a FAQ category written in Czech but not in Slovak is listed under `faq`.
     * @input 'sk' added switched off; a category with only Czech; GET languages/web/completeness
     * @output sk lacks faq >= 1; switching sk on refused (422, incomplete.sk.faq)
     */
    public function test_missing_content_keeps_a_language_off(): void
    {
        $this->signIn($this->userWith(['web-edit-website-view', 'web-edit-website-update']));
        $list = fn (bool $sk) => ['languages' => json_encode([['code' => 'cz', 'name' => 'Čeština', 'active' => true], ['code' => 'sk', 'name' => 'Slovenčina', 'active' => $sk]])];
        $this->post('/api/languages/web', $list(false))->assertNoContent();
        WebFaqCategory::first()->update(['name_i18n' => ['cz' => 'Obecné']]);

        $this->assertGreaterThanOrEqual(1, $this->getJson('/api/languages/web/completeness')->assertOk()->json('data.sk.faq'));
        $this->postJson('/api/languages/web', $list(true))->assertStatus(422)->assertJsonStructure(['errors' => ['incomplete' => ['sk' => ['faq']]]]);
    }

    /**
     * @description Only a text written in some language can miss another one: an empty question is no
     *   gap, and no language means no gap.
     * @input A category and a question with all texts empty; counts for cz + en and for no language.
     * @output faq 0 both times; the question knows its category.
     */
    public function test_an_unwritten_text_is_not_missing(): void
    {
        WebFaqCategory::query()->delete();
        $category = WebFaqCategory::create(['name_i18n' => ['cz' => ''], 'sort_order' => 1]);
        $item = $category->items()->create(['question_i18n' => ['cz' => ' '], 'answer_i18n' => [], 'sort_order' => 1]);

        $this->assertSame(['faq' => 0], WebContentMissing::counts(['cz', 'en']));
        $this->assertSame(['faq' => 0], WebContentMissing::counts([]));
        $this->assertTrue($item->category->is($category));
    }

    /**
     * @description Whether a web log entry with the description exists.
     * @param string $description Expected description.
     * @return void
     */
    private function assertCoreLogLike(string $description): void
    {
        $this->assertTrue(\App\Apps\Web\Models\WebLog::where('description', $description)->exists(), "Web log '{$description}' not found.");
    }
}
