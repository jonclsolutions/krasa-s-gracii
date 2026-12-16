<!--
  @file content.md
  @path docs/apps/web/content.md
  @project JS web-platform
  @author JS
  @created 2026
  @description Content of the public website (in Czech): the FAQ edited in the admin and its languages.
  @dependencies WebFaqCategory, WebFaqItem, WebFaqController, migration 2026_11_11_000000_create_web_faq
-->

# Obsah veřejného webu (FAQ)

- FAQ je obsah v databázi, upravovaný v administraci: **Web → Texty webu**, záložka **FAQ**
  (oprávnění `web-edit-website-view` / `-update`; API `web/faq`, veřejně `public/web/faq`).
  - Kategorie s otázkami a odpověďmi; nová instalace začíná prázdná.
  - Každý text po jazycích modulu webu; editor počítá chybějící překlady po jazycích a označí
    prázdná pole – web na jejich místě ukáže `Cannot load text`.
  - Texty jsou prostý text (značky odstraní API), web zachová jejich konce řádků – žádné HTML.
  - Ukládají se jen jazyky modulu webu (texty jiných / smazaných jazyků se při uložení zahodí).
    Smazání jazyka webu (nebo jeho vynechání ze seznamu jazyků) smaže i jeho texty FAQ – na serveru
    nezůstane nic z jazyka, který už neexistuje.
  - Vše v záložce se ukládá najednou; vynechané položky se smažou.
- Texty stránek (nadpisy, odstavce, tlačítka) jsou jinde – v překladech, viz
  [docs/api/public-translations.md](../../api/public-translations.md).
