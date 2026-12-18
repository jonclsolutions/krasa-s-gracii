<?php
/**
 * @file WebPriceCategory.php
 * @path app/Apps/Web/Models/WebPriceCategory.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Heading of the price list of the public website with its items; managed in the admin
 *   (web/edit-website, tab Ceník).
 * @note Author of the record (issue #82): HasAuthorship - created_by_* / updated_by_*.
 */

namespace App\Apps\Web\Models;

use App\Models\Concerns\HasAuthorship;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int         $id
 * @property string      $name       Heading ('' = a group without a heading).
 * @property string|null $note       Plain text under the heading (line breaks kept).
 * @property string|null $art        Drawing beside the heading (one of ARTS, null = none).
 * @property int         $sort_order Position on the page (0 = first).
 */
class WebPriceCategory extends Model
{
    use HasAuthorship;

    /**
     * @description Drawings the website has for a group (PRICE_ARTS in price-art.component.ts - the same
     *   keys).
     */
    public const ARTS = ['skin_care', 'make_up', 'course', 'wedding', 'brushes', 'lashes', 'nails', 'perfume'];

    /** @var string Table of the model. */
    protected $table = 'web_price_categories';

    /** @var array<int, string> The attributes that are mass assignable. */
    protected $fillable = ['name', 'note', 'art', 'sort_order'];

    /**
     * @description Items of the category in their order.
     * @return HasMany<WebPriceItem>
     */
    public function items(): HasMany
    {
        return $this->hasMany(WebPriceItem::class, 'category_id')->orderBy('sort_order')->orderBy('id');
    }
}
