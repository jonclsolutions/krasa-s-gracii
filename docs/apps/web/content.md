<!--
  @file content.md
  @path docs/apps/web/content.md
  @project JS web-platform
  @author JS
  @created 2026
  @description Content of the public website (in Czech): the FAQ, the price list, the gallery and the references edited in the admin.
  @dependencies WebFaqCategory, WebFaqItem, WebFaqController, migrations 2026_11_11_000000_create_web_faq,
    2026_12_17_000000_web_default_faq; WebPriceCategory, WebPriceItem, WebPriceListController, migration
    2026_12_17_000001_create_web_price_list, 2026_12_17_000002_web_default_price_list, 2026_12_18_000000_web_price_category_art; WebReference, WebReferenceController, migration
    2026_12_17_000003_create_web_references, 2026_12_17_000006_web_sample_references; WebGalleryPhoto, WebGalleryController, migration
    2026_12_17_000004_create_web_gallery, 2026_12_17_000005_web_default_gallery; GalleryStore; ContentTree
-->

# Obsah veřejného webu (FAQ, ceník, galerie, reference)

- FAQ je obsah v databázi, upravovaný v administraci: **Web → Texty webu**, záložka **FAQ**
  (oprávnění `web-edit-website-view` / `-update`; API `web/faq`, veřejně `public/web/faq`).
  - Kategorie s otázkami a odpověďmi. **FAQ bez otázek dostane jednou šest výchozích**
    (`Database/Seeders/data/faq.php`, migrace `2026_12_17_000000_web_default_faq`). Smazané se nevrátí
    a vlastní otázky se nikdy nepřepíšou.
  - Každý text po jazycích modulu webu; editor počítá chybějící překlady po jazycích a označí
    prázdná pole – web na jejich místě ukáže `Cannot load text`.
  - Texty jsou prostý text (značky odstraní API), web zachová jejich konce řádků – žádné HTML.
  - Ukládají se jen jazyky modulu webu (texty jiných / smazaných jazyků se při uložení zahodí).
    Smazání jazyka webu (nebo jeho vynechání ze seznamu jazyků) smaže i jeho texty FAQ – na serveru
    nezůstane nic z jazyka, který už neexistuje.
  - Vše v záložce se ukládá najednou; vynechané položky se smažou.
- **Ceník** je na stejném místě v záložce **Ceník** (stejná oprávnění; API `web/price-list`, veřejně
  `public/web/price-list`).
  - Skupiny (nadpis, kresba a poznámka jsou nepovinné) s položkami (název a cena jsou povinné).
  - Kresba je klíč z pevného seznamu (`web_price_categories.art`, `WebPriceCategory::ARTS`), ne nahraný obrázek. Skupiny
    ukázkového obsahu ji dostanou migrací `2026_12_18_000000_web_price_category_art` podle nadpisu.
  - Texty jsou jednojazyčné sloupce – web je jen česky (rozhodnutí vlastníka 17. 12. 2026).
  - Cena je text, nic se s ní nepočítá. Samotné číslo web doplní: `10000` → `10 000 Kč` (`priceText()`).
  - **Ceník bez položek dostane jednou ukázkový obsah** (`Database/Seeders/data/price_list.php`, migrace
    `2026_12_17_000002_web_default_price_list`). Smazaný se nevrátí a vlastní položky se nepřepíšou.
    **Ceny jsou jen ukázkové** – před spuštěním je klientka nahradí skutečnými.
  - Bez položek není ceník na webu ani v menu.
  - Nadpis sekce, úvod, rada pod ceníkem a tlačítko jsou texty webu `price_list.*`.
- **Galerie** je v záložce **Galerie** (stejná oprávnění; API `web/gallery`, veřejně `public/web/gallery`).
  - Ukládá se každá změna zvlášť a hned (na rozdíl od ostatních záložek): přidání, smazání, pořadí, popis.
  - Fotku jde přidat jen s potvrzením, že na ní nikdo není, nebo že všichni souhlasí; potvrzení je v logu. Odvolaný
    souhlas = fotku smazat, soubory zmizí hned.
  - Soubory patří do médií core (`core_media`, klíč `gallery.<náhodný>`, `MediaStore`): WebP v šířkách 480 / 800 /
    1600 px bez metadat, náhodné názvy, denní úklid osiřelých souborů je zná. Tabulka `web_gallery_photos` má jen
    popis a pořadí. Nejvíc 60 fotek.
  - **Prázdná galerie dostane jednou pět ukázkových obrázků** (`Database/Seeders/data/gallery.php`, migrace
    `2026_12_17_000005_web_default_gallery`). Jsou to vlastní kresby, ne fotky – nikdo na nich není a nikomu nepatří.
    Smazané se nevrátí, vlastní fotky zůstanou. **Před spuštěním je klientka nahradí svými.**
- **Reference** jsou v záložce **Reference** (stejná oprávnění; API `web/references`, veřejně
  `public/web/references`).
  - Jméno a text jsou povinné, doplnění a fotka ne. Bez fotky web ukáže kolečko se siluetou.
  - **Na web jde jen reference se souhlasem zákaznice** (`consent`); bez něj ji veřejné API vůbec nepošle.
  - Fotku prohlížeč zmenší, API ji ořízne na 256 × 256 px WebP bez metadat a uloží přímo do řádku (base64) –
    smazáním reference zmizí všechno a nikde nezůstane soubor. Adresa fotky je podepsaná a platí nejdéle
    dva dny; odvoláním souhlasu přestane fungovat hned.
  - Do logu se jméno, text ani fotka nezapisují (`AUDIT_MASKED`).
  - Na vývojovém počítači (`APP_ENV=local`) se jednou přidají tři zástupné reference označené „Ukázkový text“
    (`Database/Seeders/data/references.php`, migrace `2026_12_17_000006_web_sample_references`). **Na server se nikdy
    nedostanou** – vymyšlená reference je nekalá obchodní praktika. Větu `references.note` (jak web
    ověřuje, že reference jsou od skutečných zákaznic) vyžaduje zákon o ochraně spotřebitele.
- Uložení FAQ, ceníku i referencí dělá společný `Support/ContentTree` (celý obsah najednou, zastaralá data odmítne).
- Texty stránek (nadpisy, odstavce, tlačítka) jsou jinde – v překladech, viz
  [docs/api/public-translations.md](../../api/public-translations.md).
