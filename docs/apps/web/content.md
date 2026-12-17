<!--
  @file content.md
  @path docs/apps/web/content.md
  @project JS web-platform
  @author JS
  @created 2026
  @description Content of the public website (in Czech): the FAQ and the price list edited in the admin.
  @dependencies WebFaqCategory, WebFaqItem, WebFaqController, migrations 2026_11_11_000000_create_web_faq,
    2026_12_17_000000_web_default_faq; WebPriceCategory, WebPriceItem, WebPriceListController, migration
    2026_12_17_000001_create_web_price_list, 2026_12_17_000002_web_default_price_list; ContentTree
-->

# Obsah veřejného webu (FAQ, ceník)

- FAQ je obsah v databázi, upravovaný v administraci: **Web → Texty webu**, záložka **FAQ**
  (oprávnění `web-edit-website-view` / `-update`; API `web/faq`, veřejně `public/web/faq`).
  - Kategorie s otázkami a odpověďmi. **FAQ bez otázek dostane jednou pět výchozích**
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
  - Skupiny (nadpis a poznámka jsou nepovinné) s položkami (název a cena jsou povinné).
  - Texty jsou jednojazyčné sloupce – web je jen česky (rozhodnutí vlastníka 17. 12. 2026).
  - Cena je text, nic se s ní nepočítá. Samotné číslo web doplní: `10000` → `10 000 Kč` (`priceText()`).
  - **Ceník bez položek dostane jednou ukázkový obsah** (`Database/Seeders/data/price_list.php`, migrace
    `2026_12_17_000002_web_default_price_list`). Smazaný se nevrátí a vlastní položky se nepřepíšou.
    **Ceny jsou jen ukázkové** – před spuštěním je klientka nahradí skutečnými.
  - Bez položek není ceník na webu ani v menu.
  - Nadpis sekce, úvod a tlačítko jsou texty webu `price_list.*`.
- Uložení FAQ i ceníku dělá společný `Support/ContentTree` (celý obsah najednou, zastaralá data odmítne).
- Texty stránek (nadpisy, odstavce, tlačítka) jsou jinde – v překladech, viz
  [docs/api/public-translations.md](../../api/public-translations.md).
