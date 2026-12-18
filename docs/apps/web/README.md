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

Veřejný web Krása s grácií a jeho správa. Web je **jedna stránka** se sekcemi (úvod, o značce, služby,
jak to probíhá, ceník, o mně, galerie, reference, časté otázky, kontakt) a s menu, které vede na jejich
kotvy. Nemá žádný formulář a od návštěvníků nic neukládá – kontakt je telefon, e-mail a sociální sítě z firemního profilu. Je jen
česky a nepoužívá cookies ani měření návštěvnosti. Obsluhuje kořen domény (`servesSiteRoot()`).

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
| `dashboard`, `welcome-page`, `edit-website` (texty, názvy stránek, FAQ, ceník, galerie, reference, média) + `edit-website/editor` (vizuální editor), `logs` | `/` (sekce `#uvod`, `#o-znacce`, `#sluzby`, `#jak-to-probiha`, `#cenik`, `#o-mne`, `#galerie`, `#reference`, `#faq`, `#kontakt`), `/privacy-policy`, `/maintenance`, `/404` |

- **Sekce a kotvy** jsou na jednom místě: `public/home/home-sections.ts`. Čte je menu i stránka. Kotvy
  jsou veřejné adresy (lidé je sdílejí) – neměň je bez důvodu.
- **FAQ, ceník, galerie a reference** se na stránce i v menu objeví, až když mají aspoň jednu otázku /
  položku / fotku / referenci se souhlasem. Galerie a reference mají v menu společnou položku.
  Stránka před vykreslením čeká na ně a na písmo, nejdéle 1,5 s (`home-ready.resolver.ts`), aby odkaz na kotvu
  dojel na správné místo.
- **Menu** označuje sekci, kterou návštěvník čte (`HomeSectionsService.active`, `aria-current`); podle ní se
  mění i pozadí stránky a velikost hlavičky – viz [design.md](design.md).
- **Nová instalace začíná v údržbě** s textem „Nový web právě připravujeme“ a s rolí **Správce webu** pro
  klientku (`Database/Seeders/data`). Na vývojovém počítači je web zapnutý.
- `/home` přesměruje na `/` (vedou tam odkazy sdílených stránek, např. přihlášení).

## API, data, oprávnění

- API: `web/…` (administrace); veřejně `web/public/status` (údržba), `public/web/faq`,
  `public/web/price-list`, `public/web/gallery` a `public/web/references`; fotka reference má podepsanou adresu.
- Tabulky `web_*`: nastavení webu, log, FAQ, ceník, galerie, reference. Ostatní `web_*` a `shop_*` z `baseline.sql` jsou
  prázdné a nic je nepoužívá.
- Oprávnění: `view-web` (záložka), `web-view-dashboard`, `web-view-web-logs`,
  `web-set-maintenance-mode`, `web-edit-website-view` / `-update`, `web-welcome-page-view`.
- Napojení na core (`WebApp`): údržba (`availability()`), retence logu, upozornění na chybějící
  texty, nástěnka, texty (`translationPermission()`, `contentMissing()`), média (`mediaSlots()`), sitemap.
- **Fotky** (`home.intro`, `home.about_me`): dvě fotky na výšku 4 : 5, v šířkách 480 / 800 / 1200 px.
  Úvodní je v zrcadle s obloukem, který zakryje horní rohy a kousek boků – obličej má být uprostřed.
  Dokud je klientka nenahraje, ukazuje se `assets/images/home/photo-placeholder.svg`.
- **Kontakt**: tlačítka Zavolat a Napsat, telefon, e-mail, sociální sítě (nevyplněný údaj se nezobrazí)
  a místo setkání – text `contact.place_text` („V Praze, u mě v bytě“). Přesná adresa tam záměrně není,
  klientka ji pošle po domluvě. Sídlo je jen v patičce. Na telefonu je kontakt i v dolní liště (`contact-bar/`).
- **Patička** nese údaje podle § 435 občanského zákoníku: jméno, sídlo, IČO (z firemního profilu) a údaj
  o zápisu v rejstříku (text `footer.register_text` v Textech webu).
  Úplně dole je autor webu s odkazem na jonclsolutions.com – napevno v šabloně, v administraci se nemění.

## Další dokumenty

- [content.md](content.md) – obsah webu (FAQ, ceník, galerie, reference) v administraci
- [design.md](design.md) – vzhled veřejného webu (barvy, rozložení, přístupnost)
- [docs/api/public-translations.md](../../api/public-translations.md) – texty veřejných stránek
