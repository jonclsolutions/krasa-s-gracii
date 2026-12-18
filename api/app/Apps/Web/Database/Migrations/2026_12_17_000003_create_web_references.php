<?php
/**
 * @file 2026_12_17_000003_create_web_references.php
 * @path app/Apps/Web/Database/Migrations/2026_12_17_000003_create_web_references.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description References of the customers on the public website, written in the admin (web/edit-website,
 *   tab Reference): name, an optional detail (city, service…), the text, an optional photo and the
 *   consent of the customer - without it the reference is never public.
 * @note Personal data (GDPR): the photo is stored in the row itself (a small square WebP, base64), so
 *   deleting a reference deletes everything about the customer and no file can be left behind.
 * @note Starts empty and stays so until the owner of the website writes a real one - a made-up reference
 *   is an unfair commercial practice. Only a development computer gets placeholders
 *   (2026_12_17_000006_web_sample_references).
 */

use App\Support\Audit\Authorship;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @description Creates the table of the references.
     * @return void
     */
    public function up(): void
    {
        Schema::create('web_references', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('detail', 120)->nullable()->comment('City, service… under the name');
            $table->text('text')->comment('Plain text, line breaks kept');
            $table->mediumText('photo')->nullable()->comment('Square WebP, base64');
            $table->boolean('consent')->default(false)->comment('The customer agreed with the publication');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            Authorship::columns($table);
        });
    }

    /**
     * @description Drops the table.
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('web_references');
    }
};
