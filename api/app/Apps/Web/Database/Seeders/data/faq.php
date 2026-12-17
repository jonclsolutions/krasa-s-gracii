<?php
/**
 * @file faq.php
 * @path api/app/Apps/Web/Database/Seeders/data/faq.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description First questions of the FAQ of the website, added once by the migration
 *   2026_12_17_000000_web_default_faq: one category (its name is shown only beside another one) with its
 *   questions in their order. They say only what the other texts of the website say; the owner of the
 *   website changes them in the admin (Texty webu → FAQ).
 */

return [
    'name' => 'Obecné',
    'items' => [
        [
            'question' => 'Pro koho je Krása s grácií?',
            'answer' => 'Pro každou ženu, která chce o sebe pečovat a přitom zůstat sama sebou. Nejblíž mám k ženám po čtyřicítce, ale věk tu není hranice ani nálepka.',
        ],
        [
            'question' => 'Jak probíhá první setkání?',
            'answer' => 'Nejdřív si povíme, co potřebujete, co už používáte a kolik času chcete péči věnovat. Teprve potom vybíráme. Na nic se nemusíte připravovat.',
        ],
        [
            'question' => 'Musím vyměnit všechnu kosmetiku, kterou mám doma?',
            'answer' => 'Nemusíte. Projdeme, co už máte a co vám vyhovuje, a doplníme jen to, co opravdu využijete.',
        ],
        [
            'question' => 'Nikdy jsem se moc nelíčila. Zvládnu to sama doma?',
            'answer' => 'Ano. Ukážu vám přirozené líčení krok za krokem, abyste ho zvládla sama a cítila se v něm dobře.',
        ],
        [
            'question' => 'Jak si domluvím termín?',
            'answer' => "Zavolejte mi nebo napište, kontakty najdete níže na této stránce.\nDomluvíme se na termínu, který vám bude vyhovovat.",
        ],
    ],
];
