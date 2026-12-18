<?php
/**
 * @file 2026_12_17_000005_web_default_gallery.php
 * @path app/Apps/Web/Database/Migrations/2026_12_17_000005_web_default_gallery.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description First pictures of the gallery (Seeders/data/gallery.php), so the section can be seen and
 *   edited. Only into an empty gallery - the photos of an admin are never touched.
 * @note A migration, not the base data seeder: the seeder runs with every release and would bring the
 *   pictures back after the owner of the website has deleted them.
 * @note down() leaves them - they cannot be told from the photos of the admin any more.
 * @dependencies WebGalleryPhoto, GalleryStore
 */

use App\Apps\Web\Models\WebGalleryPhoto;
use App\Apps\Web\Support\GalleryStore;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * @description Adds the pictures, all or none, unless the gallery has a photo.
     * @return void
     */
    public function up(): void
    {
        if (WebGalleryPhoto::query()->exists()) {
            return;
        }

        $folder = __DIR__ . '/../Seeders/data/';
        DB::transaction(function () use ($folder) {
            foreach (require $folder . 'gallery.php' as $file => $caption) {
                GalleryStore::add(new UploadedFile($folder . 'gallery/' . $file, $file, 'image/webp', null, true), $caption);
            }
        });
    }

    /**
     * @description Nothing (see the note of the file).
     * @return void
     */
    public function down(): void {}
};
