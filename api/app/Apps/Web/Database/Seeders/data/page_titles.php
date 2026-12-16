<?php
/**
 * @file page_titles.php
 * @path app/Apps/Web/Database/Seeders/data/page_titles.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Browser tab titles of the web pages (legal_page_titles): one row per page key of the
 *   Angular routes (`title: 'web.page_key'`). Rows are never created from the admin - only
 *   here (WebBaseDataSeeder).
 */

return [
    [
        'area' => 'web',
        'page_key' => 'home',
        'route_path' => '/',
        'title_i18n' => ['cz' => 'Krása s grácií | kosmetická poradkyně'],
        'sort_order' => 10,
    ],
    [
        'area' => 'web',
        'page_key' => 'privacy-policy',
        'route_path' => '/privacy-policy',
        'title_i18n' => ['cz' => 'Ochrana osobních údajů | Krása s grácií'],
        'sort_order' => 110,
    ],
    [
        'area' => 'web',
        'page_key' => 'web-maintenance',
        'route_path' => '/maintenance',
        'title_i18n' => ['cz' => 'Probíhá údržba | Krása s grácií'],
        'sort_order' => 140,
    ],
    [
        'area' => 'web',
        'page_key' => 'not-found',
        'route_path' => '/404',
        'title_i18n' => ['cz' => 'Stránka nenalezena | Krása s grácií'],
        'sort_order' => 150,
    ],
];
