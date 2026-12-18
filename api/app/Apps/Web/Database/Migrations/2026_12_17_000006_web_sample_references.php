<?php
/**
 * @file 2026_12_17_000006_web_sample_references.php
 * @path app/Apps/Web/Database/Migrations/2026_12_17_000006_web_sample_references.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Placeholders of the references (Seeders/data/references.php), so the section can be seen on a
 *   development computer. Only with APP_ENV=local and only into an empty list.
 * @note Never on the server: a visitor must not see a reference nobody has written. There the list starts
 *   empty and the section is not shown until the first real one.
 * @note down() leaves them - they cannot be told from the references of the admin any more.
 * @dependencies WebReference, ContentTree
 */

use App\Apps\Web\Models\WebReference;
use App\Apps\Web\Support\ContentTree;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * @description Adds the placeholders on a development computer, unless there is a reference.
     * @return void
     */
    public function up(): void
    {
        if (!app()->environment('local') || WebReference::query()->exists()) {
            return;
        }

        $folder = __DIR__ . '/../Seeders/data/';
        // the files are already small squares - the form the admin would store them in
        ContentTree::saveList(WebReference::class, require $folder . 'references.php', fn (array $row) => [
            ...$row,
            'photo'   => $row['photo'] ? base64_encode((string) file_get_contents($folder . 'references/' . $row['photo'])) : null,
            'consent' => true,
        ]);
    }

    /**
     * @description Nothing (see the note of the file).
     * @return void
     */
    public function down(): void {}
};
