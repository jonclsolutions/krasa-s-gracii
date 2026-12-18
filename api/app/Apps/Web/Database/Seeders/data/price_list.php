<?php
/**
 * @file price_list.php
 * @path api/app/Apps/Web/Database/Seeders/data/price_list.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description First content of the price list of the website, added once by the migration
 *   2026_12_17_000002_web_default_price_list: groups with their items in the order of the page. Their drawings are
 *   added by 2026_12_18_000000_web_price_category_art.
 * @note SAMPLE prices - the owner of the website replaces them with the real ones before the launch
 *   (Texty webu → Ceník, docs/deploy/spusteni.md).
 */

return [
    [
        'name' => 'Péče o pleť',
        'art' => 'skin_care',
        'note' => "Co vás čeká:\n– povíme si, co vaše pleť potřebuje\n– ukážu vám každodenní péči\n– doporučím jen to, co opravdu využijete",
        'items' => [
            ['name' => 'Individuálně', 'price' => '1190'],
            ['name' => 'Pro dvě kamarádky', 'price' => '2190'],
        ],
    ],
    [
        'name' => 'Líčení',
        'art' => 'make_up',
        'note' => null,
        'items' => [
            ['name' => 'Denní líčení', 'price' => '1000'],
            ['name' => 'Večerní nebo plesové líčení', 'price' => '1590'],
            ['name' => 'Svatební líčení', 'price' => '3000'],
            ['name' => 'Zkouška svatebního líčení', 'price' => '1000'],
        ],
    ],
    [
        'name' => 'Kurz líčení',
        'art' => 'course',
        'note' => 'Ukážu vám přirozené líčení krok za krokem, abyste ho zvládla sama doma.',
        'items' => [
            ['name' => '1 osoba', 'price' => '1000'],
            ['name' => '2 osoby', 'price' => '1780'],
        ],
    ],
];
