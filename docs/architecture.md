<!--
  @file architecture.md
  @path docs/architecture.md
  @project JS web-platform
  @author JS
  @created 2026
  @description Architecture of the repository (in Czech): its structure, the core and the applications, the rules between them, applications switched on per installation, sysadmin-only applications, a new and a removed application.
  @dependencies api/config/apps.php, erp/src/app/apps/apps.registry.ts, AppManifest (API, frontend)
-->

# Architektura a struktura repozitáře

## Struktura repozitáře

```
web-platform/
├── api/                 Laravel API (core v app/, aplikace v app/Apps/<App>)
├── erp/                 Angular aplikace (core v src/app, aplikace v src/app/apps/<id>)
│   └── tools/           nástroje vývojáře mimo build (images/ – vložení screenshotů do SVG webu)
├── dev/                 vše pro LOKÁLNÍ prostředí (používají ho skripty init-workspace.sh a dev.sh):
│   ├── compose.yaml       služby api, queue, scheduler, erp, db, mailpit, phpmyadmin
│   ├── docker/Dockerfile  vývojový image (PHP 8.5, Composer, Node.js, Chromium)
│   ├── .env.example       nastavení prostředí Dockeru (→ dev/.env, ignorovaný gitem)
│   ├── windows/           init-workspace.ps1, dev.ps1 – za spouštěči .cmd
│   └── logs/, pids/       (ignorované gitem) jeden log na službu, PID zapisovačů logů
├── deploy/
│   ├── docker/          PRODUKČNÍ image: api.Dockerfile (PHP-FPM), web.Dockerfile (Angular + Caddy), Caddyfile
│   ├── compose.prod.yaml  produkční stack VPS (proxy, app, queue, scheduler, db) → /srv/app/compose.yaml
│   ├── production.docker.env.example  šablona /srv/app/.env na VPS
│   ├── vps/bootstrap.sh jednorázová příprava čerstvého VPS s Ubuntu (Docker, uživatel deploy, SSH, firewall)
│   ├── vps/deploy.sh    vydání, rollback, zálohy, stav hostitele (cron), napojení JS Servery na VPS (/srv/app/deploy.sh)
│   ├── vps/provision.sh jeden běh z tvého počítače: nový server + .env + prostředí GitHubu + první vydání
│   ├── release.sh       vydání: changelog → commit → tag → push (./dev.sh release <tag>)
│   └── dependencies.sh  známé zranitelnosti produkčních balíčků (./dev.sh deps-audit / deps-fix)
├── .github/workflows/   ci.yml (unit testy + build image každého push / PR), release.yml (tag v* → image → VPS), dependencies.yml (zranitelnosti závislostí – týdně)
├── docs/                dokumentace (rozcestník docs/README.md), šablony DOCS, pomocné skripty
├── templates/app/       šablona + skript nové aplikace (návod docs/new-app.md)
├── tests/
│   ├── module_removal/  check.sh – dokazuje, že aplikaci jde odebrat
│   ├── regression_tests/ ruční regresní testy (skripty + checklisty)
│   └── unit_tests/      runnery unit testů erp (Karma) a api (PHPUnit), návod docs/testing/unit-tests.md
├── init-workspace.sh    připraví čerstvě naklonovanou aplikaci pro lokální vývoj (opakovatelně)
├── init-workspace.cmd   Windows: WSL 2 + Docker Desktop + projekt ve WSL, pak init-workspace.sh
├── dev.cmd              Windows: spustí dev.sh uvnitř WSL
├── .gitattributes       pevné konce řádků (*.sh LF, *.cmd / *.ps1 CRLF)
├── dev.sh               spouští / zastavuje lokální prostředí, pouští artisan / composer / npm / testy v Dockeru
├── temp/                (ignorovaná gitem) lokální pracovní soubory – nezálohují se
```

## Aplikace (moduly)

Přehled každé aplikace (kód, stránky, API, tabulky, oprávnění) je v `docs/apps/<id>/README.md` –
viz rozcestník [docs/README.md](README.md).

Platforma je **core** se zapojenými **aplikacemi**:

| Část | API | Frontend | Co |
|---|---|---|---|
| Core | `api/app` (mimo `Apps/`) | `erp/src/app/{admin,core,public,shared}` | účty, role a oprávnění, nastavení a firemní údaje, právní dokumenty a souhlas s cookies, kalendář, auditní log, bezpečnostní monitoring, stav systému, retence dat, manuál (KB), přílohy, sdílené stránky administrace (auditní log, nástěnka, editor překladů, názvy stránek) a veřejné stránky (právní, 404) |
| Web | `api/app/Apps/Web` | `erp/src/app/apps/web` | veřejný web, jeho texty, FAQ a média |

- **Core nikdy nezávisí na aplikaci** – čte je jen z registrů `api/config/apps.php` (manifesty
  `AppManifest`: routy, migrace, view, oprávnění, logy, retence, kalendář, uploady, veřejná
  dostupnost `availability()`, konfigurace `<App>/config.php` → `config('<id>.…')`)
  a `erp/src/app/apps/apps.registry.ts` (manifesty `AppManifest`: routy administrace a veřejné,
  menu, záložka, texty, veřejná oblast, přepínač údržby `maintenance`). **Aplikace nikdy nezávisí
  na jiné** – ptá se registru (`hasApp('<id>')`). Obě pravidla jsou otestovaná
  (`ApplicationBoundariesTest`, runner erp).
- V administraci má hlavička záložku **Core** a **přepínač aplikací** (vždy jmenuje aktuální
  aplikaci); Core → *Aplikace* vypíše aplikace, které uživatel smí otevřít, pod sebou, se stavem
  veřejné části (zelená online / oranžová problém / červená údržba), lehkou diagnózou
  (`GET core/apps/status`: odpověď dat, záznamy a chyby logu za 24 h) a přepínačem. Stejný stav
  a přepínač je v hlavičce každé nástěnky aplikace (`AppStatusControlComponent`); vypnutí aplikace
  ukáže návštěvníkům její stránku údržby (API její veřejné části odpovídá 503).
- **Zapnuté podle instalace:** aplikace uvedená v `enabled` v `api/config/apps.php` (např.
  `'my-app' => env('MY_APP_ENABLED', false)`; v tomto repozitáři žádná) existuje jen tam, kde je její
  proměnná zapnutá – jinde nemá routy, záložku, plánované úlohy, upozornění, kalendář, manuál ani poznámky
  k vydání (`AppRegistry::apps()`); vytvoří se jen její tabulky (`AppRegistry::installed()`), takže
  zapnutí = proměnná + restart. Administrace se zapnuté aplikace dozví z relace (`apps`) a
  `/admin/<id>` jiné aplikace pošle zpět na začátek (`appAccessGuard`). Pro aplikace bez veřejné části.
- **Volitelné části core:** Kalendář, Aplikace, Jazyky, cookies a obchodní podmínky jde v repozitáři
  vypnout (menší web klienta je nepotřebuje, ale má stejné core jako platforma, takže opravy jdou
  přenášet beze změny). **V tomto repozitáři je vypnutých všech pět.** Přepínače jsou ve dvou
  souborech, které musí mít stejné hodnoty (hlídá `CorePagesTest`):

  | Soubor | Co vypíná |
  |---|---|
  | `api/config/core_pages.php` | API stránky (404, middleware `core.page`), její oprávnění v editoru rolí a stránku manuálu |
  | `erp/src/app/core/config/core-pages.ts` | položku menu, adresu (404 administrace), hledání a všechny odkazy na stránku |

  - `calendar` – Core → Kalendář včetně osobních událostí,
  - `apps` – Core → Aplikace; stav a přepínač údržby zůstávají na nástěnkách aplikací,
  - `languages` – Core → Jazyky; `false` = vše jen česky: veřejné stránky nabízí jen češtinu
    (`LanguageCatalog`), v Textech webu není okno „Jazyky“ ani řada jazyků a administrace nemá
    přepínač jazyka. Veřejné adresy nemají jazyk (`/privacy-policy`, ne `/cs/privacy-policy`): `language-url.ts`
    a `PublicLanguage::path()` nic nepřidávají ani neodebírají, sitemap nemá `hreflang`. Nová
    instalace dostane české znění ochrany osobních údajů (`data/document_sections_cz.php`).
    Soubor `languages.json` se nemění – po zapnutí se jazyky vrátí,
  - `cookies` – lišta cookies a její souhlasy (`POST cookie-consents` 404), metrika a retence souhlasů,
    zásady cookies a Google Analytics ve firemním profilu. `false` platí jen pro core: lištu ani
    měření nesmí mít ani layout webu a adresy Googlu nejsou v CSP (`deploy/docker/Caddyfile`),
  - `terms` – obchodní podmínky mezi právními dokumenty.

  Vypnuté `languages` mění i proxy: `Caddyfile` posílá na `/` přímo `index.html` (bez přesměrování na
  jazyk) a nemá přesměrování starých adres na `/cs/…`. Testy mají všechny přepínače zapnuté
  (`TestCase`, `useAllCorePages()` v `erp/src/testing/core-pages.ts`), takže stejná sada projde
  i v repozitáři s vypnutými částmi.
- **Aplikace jen pro sysadmina:** `AppManifest::sysadminOnly()` (API) / `sysadminOnly: true`
  (manifest administrace) – její záložka, data, záznamy kalendáře, upozornění, poznámky k vydání
  a karta jsou jen pro roli sysadmin, žádné oprávnění je neotevře (`AppManifest::openTo()`,
  `AdminModulesService` administrace a `appAccessGuard`); její routy používají middleware `sysadmin`.
- **Nová aplikace:** `templates/app/new-app.sh <id> "<Název>"` – viz [docs/new-app.md](new-app.md).
- **Odebrání aplikace:** smaž její složky (`api/app/Apps/<App>`, `api/tests/Apps/<App>`,
  `erp/src/app/apps/<id>`, `docs/apps/<id>`), její řádky v `api/config/apps.php`,
  `api/phpunit.xml` a `apps.registry.ts` a její změny (`"area": "<id>"`) v changelogu.
  `tests/module_removal/check.sh <id>` (nebo `all`) to udělá v dočasné kopii a spustí `route:list`,
  testy API, produkční build a unit testy erp bez ní. Tabulky odebrané aplikace zůstanou
  v databázi, dokud je ručně neodstraníš.
