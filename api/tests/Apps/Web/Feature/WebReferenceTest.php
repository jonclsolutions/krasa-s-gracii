<?php

/**
 * @file WebReferenceTest.php
 * @path api/tests/Apps/Web/Feature/WebReferenceTest.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Feature tests of the references of the website: the table of its migration, the placeholders of
 *   a development computer, saving the whole
 *   list with photos (admin, web/references), the public list only with the consent, the signed address
 *   of a photo, refused data and nothing personal in the audit log.
 * @dependencies
 * - Tests\TestCase (RefreshDatabase + InteractsWithAccounts), GD.
 */

namespace Tests\Apps\Web\Feature;

use App\Apps\Web\Models\WebLog;
use App\Apps\Web\Models\WebReference;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * @description GET / PUT /api/web/references; GET /api/public/web/references; GET …/{id}/photo.
 */
class WebReferenceTest extends TestCase
{
    /** @description Data URL of a PNG of the given size. */
    private function png(int $width, int $height): string
    {
        ob_start();
        imagepng(imagecreatetruecolor($width, $height));

        return 'data:image/png;base64,' . base64_encode((string) ob_get_clean());
    }

    /** @description Saves the references as an admin who may edit the website. */
    private function save(array $references): \Illuminate\Testing\TestResponse
    {
        $this->signIn($this->userWith(['web-edit-website-view', 'web-edit-website-update']));

        return $this->putJson('/api/web/references', ['references' => $references]);
    }

    /** @description A row of the admin. */
    private function row(array $values = []): array
    {
        return $values + ['name' => 'Jana', 'detail' => 'Praha', 'text' => 'Děkuji.', 'consent' => true];
    }

    /**
     * @description The migration creates and drops the table.
     * @input down(); up().
     * @output no table; an empty one with the author columns.
     */
    public function test_migration_creates_the_empty_table(): void
    {
        $migration = require app_path('Apps/Web/Database/Migrations/2026_12_17_000003_create_web_references.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('web_references'));
        $migration->up();
        $this->assertSame(0, WebReference::count());
        $this->assertTrue(Schema::hasColumns('web_references', ['photo', 'consent', 'created_by_type', 'updated_by_at']));
    }

    /**
     * @description The placeholders come only to a development computer, once, and every text says that it is
     *   a sample; the server starts without a reference.
     * @input the migration with APP_ENV=production, then local (twice), then into a list with another one.
     * @output none; 3 public ones, two with a readable photo; only the other one.
     */
    public function test_placeholders_only_on_a_development_computer(): void
    {
        $migration = require app_path('Apps/Web/Database/Migrations/2026_12_17_000006_web_sample_references.php');
        $environment = app()->environment();
        try {
            app()['env'] = 'production';
            $migration->up();
            $this->assertSame(0, WebReference::count());

            app()['env'] = 'local';
            $migration->up();
            $migration->up();
            $migration->down();
            $list = $this->getJson('/api/public/web/references')->assertOk()->json('data');
            $this->assertSame([true, false, true], array_map(fn ($row) => $row['photo_url'] !== null, $list));
            foreach ($list as $row) {
                $this->assertStringStartsWith('Ukázkový text.', $row['text']);
            }
            $this->assertSame('image/webp', getimagesizefromstring($this->get($list[0]['photo_url'])->assertOk()->getContent())['mime']);

            WebReference::query()->delete();
            WebReference::create(['name' => 'Jana', 'text' => 'Děkuji.']);
            $migration->up();
            $this->assertSame(['Jana'], WebReference::pluck('name')->all());
        } finally {
            app()['env'] = $environment;
        }
    }

    /**
     * @description The admin API needs web-edit-website-view to read and -update to save.
     * @input Account without permissions; account with view only.
     * @output 403; GET 200, PUT 403.
     */
    public function test_admin_api_needs_the_edit_website_permissions(): void
    {
        $this->signIn($this->user());
        $this->getJson('/api/web/references')->assertForbidden();
        $this->signIn($this->userWith(['web-edit-website-view']));
        $this->getJson('/api/web/references')->assertOk()->assertExactJson(['data' => []]);
        $this->putJson('/api/web/references', ['references' => []])->assertForbidden();
    }

    /**
     * @description Saving: cleaned texts in the sent order; a photo stays when it is not sent, is removed with
     *   null; the rows that were not sent are deleted.
     * @input two references, the first one with a photo; reordered without `photo`; the photo null, one left.
     * @output the texts; the photo a 256 × 256 WebP, unchanged by the second save; then none, one row.
     */
    public function test_saves_the_whole_list(): void
    {
        $data = $this->save([
            $this->row(['name' => ' <b>Jana</b>  N. ', 'text' => "Skvělé.\r\nDěkuji <i>moc</i>.", 'photo' => $this->png(600, 300)]),
            $this->row(['name' => 'Petra', 'detail' => '', 'consent' => false]),
        ])->assertOk()->json('data');
        $this->assertSame(['Jana N.', 'Praha', "Skvělé.\nDěkuji moc.", true], [$data[0]['name'], $data[0]['detail'], $data[0]['text'], $data[0]['consent']]);
        $this->assertSame([null, false, null], [$data[1]['detail'], $data[1]['consent'], $data[1]['photo_url']]);
        $photo = WebReference::find($data[0]['id'])->photo;
        $size = getimagesizefromstring(base64_decode($photo));
        $this->assertSame([256, 256, 'image/webp'], [$size[0], $size[1], $size['mime']]);

        $keep = fn (array $row) => array_diff_key($row, ['photo_url' => 1]);
        $again = $this->save([$keep($data[1]), $keep($data[0])])->assertOk()->json('data');
        $this->assertSame([$data[1]['id'], $data[0]['id']], array_column($again, 'id'));
        $this->assertSame($photo, WebReference::find($data[0]['id'])->photo);

        $left = $this->save([['photo' => null] + $keep($data[0])])->assertOk()->json('data');
        $this->assertSame([[$data[0]['id'], null]], array_map(fn ($row) => [$row['id'], $row['photo_url']], $left));
        $this->assertSame(1, WebReference::count());
    }

    /**
     * @description The website gets only the references with the consent; their photo has a signed address,
     *   which stops working with the consent - the address of the admin shows it further.
     * @input one with and one without the consent; the photo by both addresses and without a signature; the
     *   consent withdrawn.
     * @output one public row without the field `consent`; 200 WebP twice, 403; then 404 publicly, 200 admin.
     */
    public function test_public_only_with_the_consent(): void
    {
        $admin = $this->save([$this->row(['photo' => $this->png(50, 50)]), $this->row(['name' => 'Petra', 'consent' => false])])->json('data')[0];
        $public = $this->getJson('/api/public/web/references')->assertOk()->json('data');
        $this->assertSame(['Jana'], array_column($public, 'name'));
        $this->assertSame(['id', 'name', 'detail', 'text', 'photo_url'], array_keys($public[0]));
        $this->get($public[0]['photo_url'])->assertOk()->assertHeader('Content-Type', 'image/webp')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get($admin['photo_url'])->assertOk();
        $this->get("/api/web/references/{$admin['id']}/photo")->assertForbidden();

        WebReference::find($admin['id'])->update(['consent' => false]);
        $this->getJson('/api/public/web/references')->assertExactJson(['data' => []]);
        $this->get($public[0]['photo_url'])->assertNotFound();
        $this->get($admin['photo_url'])->assertOk();
    }

    /**
     * @description Refused: an empty name or text, a missing consent, a file that is no image (also under the
     *   name of one), another type, an unknown id. Nothing is saved.
     * @input each of them.
     * @output 422 every time with a Czech message; no row.
     */
    public function test_refuses_invalid_data(): void
    {
        app()->setLocale('cs');
        $this->assertStringContainsString('Jméno', $this->save([$this->row(['name' => '<b></b>'])])->assertStatus(422)->json('errors')['references.0.name'][0]);
        $this->assertStringContainsString('Text reference', $this->save([$this->row(['text' => ''])])->assertStatus(422)->json('errors')['references.0.text'][0]);
        $this->save([array_diff_key($this->row(), ['consent' => 1])])->assertStatus(422);
        $this->save([$this->row(['photo' => 'data:image/png;base64,' . base64_encode('<svg onload="x">')])])->assertStatus(422)->assertJsonStructure(['message']);
        $this->save([$this->row(['photo' => 'data:image/svg+xml;base64,PHN2Zz4='])])->assertStatus(422);
        $this->assertSame('Reference mezitím změnil někdo jiný. Načtěte stránku znovu.', $this->save([$this->row(['id' => 999])])->assertStatus(422)->json('message'));
        $this->assertSame(0, WebReference::count());
    }

    /**
     * @description Nothing about the customer is copied into the audit log (GDPR).
     * @input a saved reference with a photo; the same one changed.
     * @output two log rows with the count only - no name, text or photo in any column.
     */
    public function test_the_log_keeps_no_personal_data(): void
    {
        $id = $this->save([$this->row(['name' => 'Tajemná Osoba', 'text' => 'Soukromý text', 'photo' => $this->png(20, 20)])])->json('data.0.id');
        $this->save([$this->row(['id' => $id, 'name' => 'Tajemná Osoba', 'text' => 'Jiný soukromý text'])])->assertOk();
        $logs = WebLog::where('description', 'Updated the references: 1')->get();
        $this->assertCount(2, $logs);
        // the casts decode the JSON columns - escaped characters could not hide anything
        $copy = json_encode($logs->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        foreach (['Tajemná', 'oukromý', substr(WebReference::find($id)->photo, 0, 40)] as $personal) {
            $this->assertStringNotContainsString($personal, $copy);
        }
    }
}
