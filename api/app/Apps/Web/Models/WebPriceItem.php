<?php
/**
 * @file WebPriceItem.php
 * @path app/Apps/Web/Models/WebPriceItem.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description One service of the price list of the public website with its price; belongs to a category
 *   (WebPriceCategory, deleted with it).
 * @note Author of the record (issue #82): HasAuthorship - created_by_* / updated_by_*.
 */

namespace App\Apps\Web\Models;

use App\Models\Concerns\HasAuthorship;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int    $id
 * @property int    $category_id
 * @property string $name       Name of the service.
 * @property string $price      Price as a text (`1 000 Kč`, `od 500 Kč`).
 * @property int    $sort_order Position inside the category.
 */
class WebPriceItem extends Model
{
    use HasAuthorship;

    /** @var string Table of the model. */
    protected $table = 'web_price_items';

    /** @var array<int, string> The attributes that are mass assignable. */
    protected $fillable = ['category_id', 'name', 'price', 'sort_order'];
}
