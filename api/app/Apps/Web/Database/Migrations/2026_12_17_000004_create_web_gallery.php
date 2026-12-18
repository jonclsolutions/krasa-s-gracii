<?php
/**
 * @file 2026_12_17_000004_create_web_gallery.php
 * @path app/Apps/Web/Database/Migrations/2026_12_17_000004_create_web_gallery.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Photos of the gallery on the public website (web/edit-website, tab Galerie): the order and
 *   the description of each; the files are a medium of the core (core_media, MediaStore).
 * @note The first pictures come with 2026_12_17_000005_web_default_gallery; the section is on the website
 *   only with a photo.
 */

use App\Support\Audit\Authorship;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @description Creates the table of the photos.
     * @return void
     */
    public function up(): void
    {
        Schema::create('web_gallery_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_id')->unique()->constrained('core_media')->cascadeOnDelete();
            $table->string('caption', 150)->nullable()->comment('Description under the photo and for screen readers');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            Authorship::columns($table);
        });
    }

    /**
     * @description Drops the table (the files stay in core_media).
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('web_gallery_photos');
    }
};
