<?php
/**
 * @file web_site_settings.php
 * @path app/Apps/Web/Database/Seeders/data/web_site_settings.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Default row of web_site_settings (singleton id 1): web switched on, no
 *   maintenance message (both editable in the admin).
 */

return [
    'is_web_active' => 1,
    // null = the maintenance page shows its own translated text (the admin writes one when switching off)
    'web_maintenance_message' => null,
];
