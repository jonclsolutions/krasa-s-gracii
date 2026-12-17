<?php
/**
 * @file web_site_settings.php
 * @path app/Apps/Web/Database/Seeders/data/web_site_settings.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Default row of web_site_settings (singleton id 1). A new installation starts with the
 *   website switched OFF: the visitors see the maintenance page until the company details, the texts
 *   and the privacy policy are ready (Nástěnka webu → Údržba switches it on). On a development
 *   computer (APP_ENV=local) it is on. Only the first seed of an empty database writes this row.
 */

return [
    'is_web_active' => app()->environment('local'),
    'web_maintenance_message' => app()->environment('local') ? null : 'Nový web právě připravujeme. Brzy tu najdete všechno důležité.',
];
