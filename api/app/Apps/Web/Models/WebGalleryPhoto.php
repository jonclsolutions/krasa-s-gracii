<?php
/**
 * @file WebGalleryPhoto.php
 * @path app/Apps/Web/Models/WebGalleryPhoto.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Photo of the gallery on the public website; managed in the admin (web/edit-website, tab
 *   Galerie). Its files are a medium of the core: MediaStore re-encodes them without metadata, knows them
 *   when orphans are pruned and deletes them with the medium.
 * @note The description may name a person, so the audit log notes only that it changed (AUDIT_MASKED).
 * @note Author of the record (issue #82): HasAuthorship - created_by_* / updated_by_*; the author confirmed
 *   the consent of the people in the photo.
 */

namespace App\Apps\Web\Models;

use App\Models\Concerns\HasAuthorship;
use App\Models\Core\CoreMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int         $id
 * @property int         $media_id
 * @property string|null $caption    Description, null = none.
 * @property int         $sort_order Position in the gallery (0 = first).
 * @property CoreMedia   $media      Stored files.
 */
class WebGalleryPhoto extends Model
{
    use HasAuthorship;

    /** @var array<int, string> Personal attributes the audit log masks. */
    public const AUDIT_MASKED = ['caption'];

    /** @var string Table of the model. */
    protected $table = 'web_gallery_photos';

    /** @var array<int, string> The attributes that are mass assignable. */
    protected $fillable = ['media_id', 'caption', 'sort_order'];

    /** @var array<string, string> The attributes that should be cast to native types. */
    protected $casts = ['media_id' => 'integer', 'sort_order' => 'integer'];

    /**
     * @description Stored files of the photo.
     * @return BelongsTo
     */
    public function media(): BelongsTo
    {
        return $this->belongsTo(CoreMedia::class, 'media_id');
    }
}
