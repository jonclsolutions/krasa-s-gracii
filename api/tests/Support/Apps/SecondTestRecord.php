<?php
/**
 * @file SecondTestRecord.php
 * @path api/tests/Support/Apps/SecondTestRecord.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Record of the second test application: a title, a contact e-mail (personal data) and
 *   a state, with attachments, a former single file on the public disk, the trash, the author and
 *   the history - everything the core does with the records of its applications.
 * @dependencies CoreAttachment, HasAuthorship, HasHistory; table second_records (SecondTestSchema).
 */

namespace Tests\Support\Apps;

use App\Models\Concerns\HasAuthorship;
use App\Models\Concerns\HasHistory;
use App\Models\Core\CoreAttachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class SecondTestRecord extends Model
{
    use HasAuthorship, HasHistory, SoftDeletes;

    /** @description Column of the former single file (PurgesRecords deletes it with the record). */
    public const LEGACY_FILE_COLUMN = 'legacy_path';

    /** @var string */
    protected $table = 'second_records';

    /** @var string[] */
    protected $fillable = ['title', 'contact_email', 'note', 'state', 'legacy_path'];

    /**
     * @description Its attachments.
     * @return MorphMany
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(CoreAttachment::class, 'attachable');
    }
}
