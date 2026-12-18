<?php
/**
 * @file references.php
 * @path api/app/Apps/Web/Database/Seeders/data/references.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Placeholders of the references for a development computer, added once by the migration
 *   2026_12_17_000006_web_sample_references; `photo` is a file of the folder references/ (drawings, no real
 *   people).
 * @note Every text says that it is a sample. Never write an invented experience of a customer here - a made-up
 *   reference is an unfair commercial practice, also when it only stays on the website by mistake.
 */

return [
    [
        'name'   => 'Jméno klientky',
        'detail' => 'Město nebo služba',
        'text'   => 'Ukázkový text. Sem přijde krátká reference skutečné klientky – stačí dvě nebo tři věty o tom, jak se u vás cítila.',
        'photo'  => 'portret-1.webp',
    ],
    [
        'name'   => 'Ukázka bez fotky',
        'detail' => null,
        'text'   => "Ukázkový text. Bez fotky se ukáže kolečko se siluetou a doplnění pod jménem může chybět.\n\nDelší reference se rozdělí do odstavců jako tady. Karty vedle sebe zůstanou stejně vysoké a jméno je vždy dole.",
        'photo'  => null,
    ],
    [
        'name'   => 'Jméno a iniciála',
        'detail' => 'Například Hodinka krásy',
        'text'   => 'Ukázkový text. Reference upravíte nebo smažete v administraci: Texty webu → Reference.',
        'photo'  => 'portret-2.webp',
    ],
];
