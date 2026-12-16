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
        'title_i18n' => ['cz' => 'Úvod | Krása s grácií'],
        'sort_order' => 10,
    ],
    [
        'area' => 'web',
        'page_key' => 'services',
        'route_path' => '/services',
        'title_i18n' => ['cz' => 'Služby | Krása s grácií'],
        'sort_order' => 20,
    ],
    [
        'area' => 'web',
        'page_key' => 'about-us',
        'route_path' => '/about-us',
        'title_i18n' => ['cz' => 'O nás | Krása s grácií'],
        'sort_order' => 40,
    ],
    [
        'area' => 'web',
        'page_key' => 'contact',
        'route_path' => '/contact',
        'title_i18n' => ['cz' => 'Kontakt | Krása s grácií'],
        'sort_order' => 50,
    ],
    [
        'area' => 'web',
        'page_key' => 'faq',
        'route_path' => '/faq',
        'title_i18n' => ['cz' => 'Často kladené otázky | Krása s grácií'],
        'sort_order' => 60,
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
