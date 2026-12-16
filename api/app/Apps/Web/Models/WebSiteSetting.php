<?php
/**
 * @file WebSiteSetting.php
 * @path app/Apps/Web/Models/WebSiteSetting.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Global settings of the public web: maintenance mode (flag + message for
 * visitors) and the copyright line of the footer.
 */

namespace App\Apps\Web\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @description Stores the public web's global availability state (maintenance mode),
 * the message shown to visitors while it is disabled and whether the footer shows the copyright line.
 *
 * @property bool $is_web_active Whether the public web is enabled.
 * @property string|null $web_maintenance_message Message displayed to visitors when disabled.
 * @property bool $show_footer_copyright Whether the footer shows the copyright line.
 */
class WebSiteSetting extends Model
{
    /**
     * @var string The table associated with the model.
     */
    protected $table = 'web_site_settings';

    /**
     * @var array<int, string> The attributes that are mass assignable.
     */
    protected $fillable = [
        'is_web_active',
        // Footer of the public pages: the copyright line shown (migration 2026_11_30_000000).
        'show_footer_copyright',
        'web_maintenance_message',
    ];

    /**
     * @var array<string, string> The attributes that should be cast.
     */
    protected $casts = [
        'is_web_active'         => 'boolean',
        'show_footer_copyright' => 'boolean',
    ];
}
