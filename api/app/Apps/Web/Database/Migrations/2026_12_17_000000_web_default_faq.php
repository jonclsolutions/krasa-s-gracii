<?php
/**
 * @file 2026_12_17_000000_web_default_faq.php
 * @path app/Apps/Web/Database/Migrations/2026_12_17_000000_web_default_faq.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description First questions of the FAQ (Seeders/data/faq.php), so the website does not start without
 *   the section. Only into a FAQ without a question - the ones written by an admin are never touched; an
 *   empty category does not count (the website does not show it) and stays as it is.
 * @note A migration, not the base data seeder: the seeder runs with every release and would bring the
 *   questions back after the owner of the website has deleted them.
 * @note down() leaves them - they cannot be told from the questions of the admin any more.
 * @dependencies WebFaqCategory, WebFaqItem
 */

use App\Apps\Web\Models\WebFaqCategory;
use App\Apps\Web\Models\WebFaqItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * @description Adds the category with its questions, unless the FAQ has a question.
     * @return void
     */
    public function up(): void
    {
        if (WebFaqItem::query()->exists()) {
            return;
        }

        $faq = require __DIR__ . '/../Seeders/data/faq.php';
        DB::transaction(function () use ($faq) {
            $category = WebFaqCategory::create(['name_i18n' => ['cz' => $faq['name']], 'sort_order' => 0]);
            foreach ($faq['items'] as $index => $item) {
                WebFaqItem::create([
                    'category_id' => $category->id,
                    'question_i18n' => ['cz' => $item['question']],
                    'answer_i18n' => ['cz' => $item['answer']],
                    'sort_order' => $index,
                ]);
            }
        });
    }

    /**
     * @description Nothing (see the note of the file).
     * @return void
     */
    public function down(): void {}
};
