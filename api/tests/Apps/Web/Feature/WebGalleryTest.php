<?php

/**
 * @file WebGalleryTest.php
 * @path api/tests/Apps/Web/Feature/WebGalleryTest.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Feature tests of the photo gallery of the website: the table of its migration, the first pictures of a new installation, adding a photo
 *   only with the consent, the order and the descriptions, deleting with the files, refused data, a failed
 *   save leaves no file, the files are known when orphans are pruned.
 * @dependencies
 * - Tests\TestCase (RefreshDatabase + InteractsWithAccounts), fake public disk, GD.
 */

namespace Tests\Apps\Web\Feature;

use App\Apps\Web\Http\Controllers\WebGalleryController;
use App\Apps\Web\Models\WebGalleryPhoto;
use App\Apps\Web\Models\WebLog;
use App\Apps\Web\Support\GalleryStore;
use App\Models\Core\CoreMedia;
use App\Support\Media\MediaStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

/**
 * @description GET / POST / PUT / DELETE /api/web/gallery; GET /api/public/web/gallery.
 */
class WebGalleryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->signIn($this->userWith(['web-edit-website-view', 'web-edit-website-update']));
    }

    /** @description Uploads a photo. */
    private function upload(array $values = [], int $width = 900, int $height = 600): TestResponse
    {
        return $this->postJson('/api/web/gallery', $values + ['file' => UploadedFile::fake()->image('photo.jpg', $width, $height), 'consent' => '1']);
    }

    /**
     * @description The migration creates and drops the table.
     * @input down(); up().
     * @output no table; an empty one with the author columns.
     */
    public function test_migration_creates_the_empty_table(): void
    {
        $migration = require app_path('Apps/Web/Database/Migrations/2026_12_17_000004_create_web_gallery.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('web_gallery_photos'));
        $migration->up();
        $this->assertSame(0, WebGalleryPhoto::count());
        $this->assertTrue(Schema::hasColumns('web_gallery_photos', ['media_id', 'caption', 'created_by_type', 'updated_by_at']));
    }

    /**
     * @description A new installation gets the sample pictures once - never into a gallery with a photo and
     *   never again after they were deleted by an admin (a migration runs once).
     * @input the migration twice, down(); a gallery with another photo.
     * @output 5 public pictures with descriptions, each in three widths; still 5; only the other photo.
     */
    public function test_first_content_of_a_new_installation(): void
    {
        $migration = require app_path('Apps/Web/Database/Migrations/2026_12_17_000005_web_default_gallery.php');
        $migration->up();
        $migration->up();
        $migration->down();
        $list = $this->getJson('/api/public/web/gallery')->assertOk()->json('data');
        $this->assertSame(['Odstíny rtěnek', 'Péče o pleť', 'Výběr odstínů', 'Štětce na líčení', 'Sérum'], array_column($list, 'caption'));
        foreach ($list as $photo) {
            $this->assertSame([480, 800, 1600], array_column($photo['media']['variants'], 'width'));
        }
        $this->assertCount(15, Storage::disk('public')->allFiles());

        WebGalleryPhoto::with('media')->get()->each(fn ($photo) => GalleryStore::delete($photo));
        $id = $this->upload([], 20, 20)->json('data.id');
        $migration->up();
        $this->assertSame([$id], WebGalleryPhoto::pluck('id')->all());
    }

    /**
     * @description The admin API needs web-edit-website-view to read and -update to change anything.
     * @input Account without permissions; account with view only.
     * @output 403; GET 200, the rest 403.
     */
    public function test_admin_api_needs_the_edit_website_permissions(): void
    {
        $this->signIn($this->user());
        $this->getJson('/api/web/gallery')->assertForbidden();
        $this->signIn($this->userWith(['web-edit-website-view']));
        $this->getJson('/api/web/gallery')->assertOk()->assertExactJson(['data' => []]);
        $this->upload()->assertForbidden();
        $this->putJson('/api/web/gallery', ['photos' => []])->assertForbidden();
        $this->deleteJson('/api/web/gallery/1')->assertForbidden();
    }

    /**
     * @description A photo is stored in the widths of the gallery and is public at once; then the order and the
     *   descriptions (plain texts) are saved.
     * @input photo 900 × 600, photo 300 × 400; both in the other order, one with a description.
     * @output widths 480 / 800 / 900 and 300 with their files, known to the pruning of orphans; the new order
     *   publicly, a cleaned description and null.
     */
    public function test_adds_and_orders_photos(): void
    {
        $first = $this->upload()->assertOk()->json('data');
        $second = $this->upload([], 300, 400)->assertOk()->json('data');
        $this->assertSame([480, 800, 900], array_column($first['media']['variants'], 'width'));
        $this->assertSame([[300, 400], null], [[$second['media']['width'], $second['media']['height']], $second['caption']]);
        $this->assertArrayNotHasKey('size_bytes', $first['media']);
        $files = Storage::disk('public')->allFiles();
        $this->assertCount(4, $files);
        $this->assertEqualsCanonicalizing($files, MediaStore::knownFiles());

        $this->putJson('/api/web/gallery', ['photos' => [['id' => $second['id'], 'caption' => ' <b>Večerní</b>  líčení '], ['id' => $first['id'], 'caption' => '']]])->assertOk();
        $public = $this->getJson('/api/public/web/gallery')->assertOk()->json('data');
        $this->assertSame([[$second['id'], 'Večerní líčení'], [$first['id'], null]], array_map(fn ($photo) => [$photo['id'], $photo['caption']], $public));
        $this->assertSame(['id', 'caption', 'media'], array_keys($public[0]));
    }

    /**
     * @description Deleting removes the row, the medium and its files; nothing of the rest.
     * @input two photos, the first one deleted; an unknown id.
     * @output one photo left with its files; 404.
     */
    public function test_deletes_a_photo_with_its_files(): void
    {
        $first = $this->upload([], 300, 300)->json('data');
        $second = $this->upload([], 300, 300)->json('data');
        $this->deleteJson("/api/web/gallery/{$first['id']}")->assertOk();
        $this->assertSame([$second['id']], WebGalleryPhoto::pluck('id')->all());
        $this->assertSame([$second['media']['path']], Storage::disk('public')->allFiles());
        $this->assertSame(1, CoreMedia::count());
        $this->deleteJson('/api/web/gallery/999')->assertNotFound();
    }

    /**
     * @description Refused: no consent, a file that is no photo, a full gallery, an order that does not hold
     *   exactly the photos of the gallery. Nothing is stored.
     * @input each of them.
     * @output 422 every time, the own messages in Czech; no new file.
     */
    public function test_refuses_invalid_data(): void
    {
        app()->setLocale('cs');
        $this->assertStringContainsString('Souhlas', $this->upload(['consent' => '0'])->assertStatus(422)->json('errors')['consent'][0]);
        $this->upload(['file' => UploadedFile::fake()->createWithContent('photo.svg', '<svg onload="x"/>')])->assertStatus(422);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk');
        $this->upload(['file' => UploadedFile::fake()->createWithContent('photo.png', $png)])->assertStatus(422)->assertJsonPath('message', 'Soubor není čitelný obrázek.');
        $this->assertSame([], Storage::disk('public')->allFiles());

        $id = $this->upload([], 20, 20)->json('data.id');
        foreach ([[], [['id' => 999]], [['id' => $id], ['id' => 999]]] as $photos) {
            $this->putJson('/api/web/gallery', ['photos' => $photos])->assertStatus(422)->assertJsonPath('message', 'Galerii mezitím změnil někdo jiný. Načtěte stránku znovu.');
        }
        $this->putJson('/api/web/gallery', ['photos' => [['id' => $id], ['id' => $id]]])->assertStatus(422);

        for ($i = 1; $i < WebGalleryController::MAX_PHOTOS; $i++) {
            $media = CoreMedia::create(['module' => 'web', 'slot_key' => "gallery.test{$i}", 'type' => 'image', 'path' => "media/web/{$i}.webp", 'size_bytes' => 1]);
            WebGalleryPhoto::create(['media_id' => $media->id]);
        }
        $this->upload()->assertStatus(422)->assertJsonPath('message', 'Galerie je plná. Nejdřív nějakou fotku smažte.');
    }

    /**
     * @description When the photo cannot be saved, its files and its medium are deleted too.
     * @input the model refuses to be created.
     * @output 500; no file, no medium.
     */
    public function test_a_failed_save_leaves_no_file(): void
    {
        WebGalleryPhoto::creating(fn () => throw new RuntimeException('down'));
        try {
            $this->upload()->assertStatus(500);
        } finally {
            WebGalleryPhoto::flushEventListeners();
        }
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame(0, CoreMedia::count());
    }

    /**
     * @description The log says that the consent was confirmed; a description is never copied into it.
     * @input a photo with a description.
     * @output the rows of adding and updating; the description in none of them.
     */
    public function test_the_log_keeps_no_description(): void
    {
        $id = $this->upload([], 20, 20)->json('data.id');
        $this->putJson('/api/web/gallery', ['photos' => [['id' => $id, 'caption' => 'Tajemná Osoba']]])->assertOk();
        $logs = WebLog::whereIn('description', ['Added a photo to the gallery, consent confirmed', 'Updated the gallery: 1'])->get();
        $this->assertCount(2, $logs);
        $this->assertStringNotContainsString('Tajemná', json_encode($logs->toArray(), JSON_UNESCAPED_UNICODE));
    }
}
