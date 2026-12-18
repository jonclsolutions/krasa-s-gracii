<?php
/**
 * @file WebReference.php
 * @path app/Apps/Web/Models/WebReference.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Reference of a customer on the public website; managed in the admin (web/edit-website, tab
 *   Reference). Public only with the consent of the customer.
 * @note Everything about the customer is personal data: the audit log notes only that it changed
 *   (AUDIT_MASKED), deleting the row deletes the photo too.
 * @note Author of the record (issue #82): HasAuthorship - created_by_* / updated_by_*.
 */

namespace App\Apps\Web\Models;

use App\Models\Concerns\HasAuthorship;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

/**
 * @property int         $id
 * @property string      $name       Name of the customer as she wants to be shown.
 * @property string|null $detail     City, service… under the name.
 * @property string      $text       Plain text (line breaks kept).
 * @property string|null $photo      Square WebP, base64; null = the silhouette.
 * @property bool        $consent    The customer agreed with the publication.
 * @property int         $sort_order Position on the page (0 = first).
 */
class WebReference extends Model
{
    use HasAuthorship;

    /** @var array<int, string> Personal attributes the audit log masks. */
    public const AUDIT_MASKED = ['name', 'detail', 'text', 'photo'];

    /** @var string Table of the model. */
    protected $table = 'web_references';

    /** @var array<int, string> The attributes that are mass assignable. */
    protected $fillable = ['name', 'detail', 'text', 'photo', 'consent', 'sort_order'];

    /** @var array<string, string> The attributes that should be cast to native types. */
    protected $casts = ['consent' => 'boolean', 'sort_order' => 'integer'];

    /**
     * @description Signed relative address of the photo (an <img> sends no token), the same all day, so the
     *   browser keeps the photo; `v` changes with every new one.
     * @param bool $preview For the admin: the address works also without the consent.
     * @return string|null null without a photo.
     */
    public function photoUrl(bool $preview = false): ?string
    {
        return $this->photo === null ? null : URL::temporarySignedRoute(
            'web.references.photo',
            now()->addDays(2)->startOfDay(),
            ['id' => $this->id, 'v' => substr(sha1($this->photo), 0, 12)] + ($preview ? ['preview' => 1] : []),
            false
        );
    }
}
