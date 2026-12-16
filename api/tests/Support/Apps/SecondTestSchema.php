<?php
/**
 * @file SecondTestSchema.php
 * @path api/tests/Support/Apps/SecondTestSchema.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Tables of the second test application (SQLite) - created by TestSchema for every
 *   test; the application itself is registered only by the tests that need it.
 * @dependencies TestSchema (audit log shape), Authorship
 */

namespace Tests\Support\Apps;

use App\Support\Audit\Authorship;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\Support\TestSchema;

final class SecondTestSchema
{
    /**
     * @description Creates its log and the table of its records.
     * @return void
     */
    public static function create(): void
    {
        TestSchema::auditLog('second_logs');
        Schema::create('second_records', function (Blueprint $t) {
            Authorship::columns($t);
            $t->id();
            $t->string('title')->default('Record');
            $t->string('contact_email')->nullable();
            $t->text('note')->nullable();
            $t->string('state', 20)->default('new');
            $t->string('legacy_path')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
    }
}
