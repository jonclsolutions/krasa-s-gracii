<!--
  @file README.md
  @path docs/apps/web/README.md
  @project JS web-platform
  @author JS
  @created 2026
  @description Overview (in Czech) of the application Web: what it does, where its code lives, its
    pages, API, tables, permissions, hooks into the core, tests and further documents.
  @dependencies api/app/Apps/Web, erp/src/app/apps/web, api/tests/Apps/Web
-->

# Web

Veřejný web a jeho správa: úvod, služby, o nás, kontakt a FAQ; texty webu, FAQ a média. Web nemá
žádný formulář a od návštěvníků nic neukládá – kontakt je telefon, e-mail a sociální sítě z
firemního profilu. Obsluhuje kořen domény (`servesSiteRoot()`).

## Kde je kód

| Část | Cesta |
|---|---|
| API | `api/app/Apps/Web` (manifest `WebApp.php`, `routes.php`) |
| Frontend | `erp/src/app/apps/web` (manifest `web.app.ts`, `admin/`, `public/`) |
| Testy | `api/tests/Apps/Web`, specy vedle kódu v `erp/src/app/apps/web` |
| Manuál administrace | `api/app/Apps/Web/Resources/knowledge-base` |

## Stránky

| Administrace (`/admin/web/…`) | Veřejně |
|---|---|
| `dashboard`, `welcome-page`, `edit-website` (texty, názvy stránek, FAQ, média) + `edit-website/editor` (vizuální editor), `logs` | `/home`, `/services`, `/about-us`, `/contact`, `/faq`, `/privacy-policy`, `/tos`, `/cookies-policy`, `/maintenance`, `/404` (vše s jazykem v adrese, `/cs/…`) |

Navigace veřejného webu: hlavička Domů · Služby · O nás · Kontakt, vedle ní FAQ.

## API, data, oprávnění

- API: `web/…` (administrace); veřejně `web/public/status` (údržba) a `public/web/faq`.
- Tabulky `web_*`: nastavení webu, log, FAQ. Ostatní `web_*` a `shop_*` z `baseline.sql` jsou
  prázdné a nic je nepoužívá.
- Oprávnění: `view-web` (záložka), `web-view-dashboard`, `web-view-web-logs`,
  `web-set-maintenance-mode`, `web-edit-website-view` / `-update`, `web-welcome-page-view`.
- Napojení na core (`WebApp`): údržba (`availability()`), retence logu, upozornění na chybějící
  texty, nástěnka, texty po jazycích (`translationPermission()`, `languageDeleted()`,
  `contentMissing()`), média (`mediaSlots()`), sitemap.
- **Snímek administrace na homepage** (`home.hero`) se ukládá **bezztrátově** (`'lossless' => true`:
  WebP lossless na serveru, PNG při zmenšení v prohlížeči) v šířkách 800 / 1600 / 2720 px (2720 =
  rámeček 1360 px na 2× displeji). Ztrátové WebP rozmazávalo drobný text snímků; fotky zůstávají
  ztrátové (mnohem menší soubory). Nahrávej snímek aspoň 2720 px široký.
- **O nás – čísla** (`/about-us`, varianta B 2026-12): viditelný nadpis `about_us.stats.heading`,
  velká obrysová čísla (Poppins, `-webkit-text-stroke`, bez gradientu) na středu pod krátkou akcentovou linkou,
  popisek pod nimi, tři sloupce i na telefonu; u spodního okraje tenké SVG vlny přes celou šířku
  (dekorace `aria-hidden`, cesty počítá `AboutUsComponent.waves()`). Bez pásu s pozadím.
- **FAQ** (`/faq`, 2026-12): jeden sloupec 720 px uprostřed (bez levého panelu s kontakty – ty jsou
  ve footeru), pod hrdinou štítky kategorií, pod otázkami jen blok „Nenašli jste odpověď?“
  (`faq.sidebar_title`) s hlavním tlačítkem na Kontakt (`faq.sidebar_cta`). Podtitulek `faq.hero_sub`
  kontakt neopakuje; texty `sidebar_text` a `section_label` zrušené.
- **Kontakt** (`/contact`): jeden sloupec s textem a údaji z firemního profilu (e-mail, telefon, adresa,
  sociální sítě); nevyplněný údaj se nezobrazí.
- **Ukázkové video na homepage** (`home.demo_video`): při přehrávání má vpravo nahoře tlačítko
  „Zvětšit“ (na hover, na dotykových zařízeních stále) – video se otevře v lightboxu na 80 % šířky
  obrazovky (telefony 96 %, nikdy vyšší než obrazovka), vpravo nahoře křížek, zavírá i Esc a klik
  vedle videa. Stejný `<video>` se přesune do lightboxu a zpět, takže hraje dál; stránka se mezitím
  neposouvá. Texty `sys_features.demo_video_expand` / `demo_video_close` (5 jazyků).

## Další dokumenty

- [content.md](content.md) – obsah webu (FAQ) v administraci
- [design.md](design.md) – design veřejného webu (rozměry, barvy, typografie, pohyb)
- [docs/api/public-translations.md](../../api/public-translations.md) – texty veřejných stránek
