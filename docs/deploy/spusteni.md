<!--
  @file spusteni.md
  @path docs/deploy/spusteni.md
  @project JS web-platform
  @author JS
  @created 2026
  @description Launch plan of the website Krása s grácií (in Czech): what is prepared, what to buy, what
    to have at hand for provision.sh, the first release, filling in the administration, switching the
    website on and how later changes get to the server.
  @dependencies docs/deploy/setup_hosting.md, docs/deploy/deploy_workflow.md, deploy/vps/provision.sh,
    .github/workflows/release.yml
-->

# Spuštění webu Krása s grácií

Pořadí kroků od repozitáře po zapnutý web. Podrobnosti ke každému kroku jsou v odkazovaných návodech,
tady je jen to, co platí pro tento web.

| Krok | Kdo | Jak dlouho | Čeká na |
|---|---|---|---|
| 1. Repozitář na GitHubu | ty | 15 minut | nic – jde udělat hned |
| 2. Doména a e-maily | ty + klientka | 1 hodina, DNS až den | rozhodnutí o názvu |
| 3. Captcha (Cloudflare Turnstile) | ty | 10 minut | doménu |
| 4. VPS | ty | 15 minut | doménu a e-maily |
| 5. `provision.sh` a první vydání | ty | 45 minut | kroky 1–4 |
| 6. Vyplnění administrace | ty + klientka | podle podkladů | krok 5 |
| 7. Zapnutí webu | ty | 15 minut | krok 6 |

Do kroku 7 vidí návštěvník stránku „Nový web právě připravujeme“. Nová instalace tak začíná sama.

## 1. Repozitář na GitHubu

1. Všechny změny jsou na `main` a **Actions → CI** je zelené. Veřejný repozitář má běh Actions zdarma.
2. Ochrana repozitáře – jednou, z tvého počítače (`gh auth login` předem):

   ```bash
   R=jonclsolutions/krasa-s-gracii
   # tajemství omylem v commitu: GitHub push odmítne
   echo '{"security_and_analysis":{"secret_scanning":{"status":"enabled"},"secret_scanning_push_protection":{"status":"enabled"}}}' \
     | gh api -X PATCH "repos/$R" --input - >/dev/null && echo OK
   # upozornění na zranitelné balíčky a návrhy oprav
   gh api -X PUT "repos/$R/vulnerability-alerts" && gh api -X PUT "repos/$R/automated-security-fixes" && echo OK
   # main nejde smazat ani přepsat (force push)
   echo '{"name":"main","target":"branch","enforcement":"active","conditions":{"ref_name":{"include":["~DEFAULT_BRANCH"],"exclude":[]}},"rules":[{"type":"deletion"},{"type":"non_fast_forward"}]}' \
     | gh api -X POST "repos/$R/rulesets" --input - >/dev/null && echo OK
   ```
3. **Settings → Actions → General** → schvalování běhů z forků: *Require approval for all external
   contributors*. Repozitář je veřejný a cizí pull request by jinak spustil testy sám.

## 2. Doména a e-maily

Postup: [setup_hosting.md](setup_hosting.md), kroky 2–6.

- **Držitel domény je klientka** (její jméno a IČO), platit může kdokoli.
- Schránky `noreply@` (odesílá web), `info@` (klientka), `sysadmin@` (ty). Hesla hned do Bitwardenu.
- SPF, DKIM a DMARC nastav hned – záznamy se šíří až den a bez nich končí kódy k přihlášení ve spamu.

## 3. Captcha

[setup_hosting.md](setup_hosting.md#11-cloudflare-turnstile), krok 11: widget pro `<doména>`
a `www.<doména>`, režim *Managed*. Chrání přihlášení do administrace.

## 4. VPS

FORPSI **VPS Linux 2-4** (2 vCPU, 4 GB RAM, 40 GB), **Ubuntu Server 24.04 LTS**, předinstalovaná
aplikace **žádná**. Heslo roota bez znaku `$`. Pak v DNS domény nastav záznamy **A**, **AAAA** a **CAA**
([krok 12](setup_hosting.md#12-dns-webu--doména-na-vps)).

## 5. `provision.sh` a první vydání

Z kořene repozitáře, se spuštěným Dockerem:

```bash
gh auth login
deploy/vps/provision.sh <IP> <doména>
```

Skript připraví server, klíče i **GitHub Actions** (prostředí `production`, deploy klíč, IP a otisk
serveru), vydá první verzi a nastaví noční zálohy. Když se zastaví, oprav příčinu a spusť ho znovu –
hotové kroky přeskočí. Zeptá se na:

| Otázka | Odpověď |
|---|---|
| je to tvůj server? (otisk) | `y` po porovnání |
| heslo roota | jednou, z Bitwardenu |
| name of the application | Enter – *Krása s grácií* |
| sender mailbox / Reply-To / Let's Encrypt | Enter – `noreply@`, `info@`, `sysadmin@` |
| password of noreply@ | z Bitwardenu, dvakrát |
| Turnstile SITE / SECRET key | z kroku 3 |
| move an existing installation? | Enter (ne) |
| release … now? | `y` – trvá 15–25 minut |
| první sysadmin | tvůj e-mail, jméno, nové heslo |
| JS Servery | tři řádky z centrály, nebo `n` a později |

Na konci ulož do Bitwardenu `.env` serveru a heslo sysadmina. Kontrola: `./dev.sh verify` bez `FAIL`.

## 6. Vyplnění administrace

Web je v údržbě, stránky ukazuje editor (**Web → Texty webu → Otevřít editor**).

1. **Core → Firemní profil:** jméno, IČO, sídlo, telefon, e-mail, logo, sociální sítě. DIČ je vypnuté –
   zapni ho jen u plátce DPH.
2. **Web → Texty webu:** texty, dvě fotky (na výšku 4 : 5, aspoň 1200 × 1500 px), časté otázky, ceník,
   fotky do galerie (jen se souhlasem lidí na nich), reference (jen se souhlasem zákaznice, ukázkové tam nejsou).
3. **Core → Právní dokumenty:** v ochraně osobních údajů přepiš `[Commercial register entry]` (např.
   „zapsaná v živnostenském rejstříku“) a `[Hosting provider]` (provozovatel VPS podle faktury), nech
   text zkontrolovat a **vydej ho**. Bez vydání se stránka ochrany údajů návštěvníkům neukáže.
4. **Core → Účty:** založ účet klientky s rolí **Správce webu**. Role je připravená: texty, fotky, FAQ,
   údržba, firemní údaje, sítě a ochrana údajů; ne účty, logy ani bezpečnost. Heslo si klientka
   nastaví sama z odkazu v e-mailu.

**Co dodá klientka**

- [ ] jméno a příjmení, IČO, sídlo, potvrzení zápisu v živnostenském rejstříku
- [ ] telefon, e-mail, odkazy na sociální sítě
- [ ] dvě fotky, ke kterým má práva; kdo je na fotce, souhlasí
- [ ] schválené texty, hlavně tři služby (péče o pleť, líčení, výběr kosmetiky)
- [ ] **ceník: nahradit ukázkové služby a ceny skutečnými** (Texty webu → Ceník); ceny musí být konečné
- [ ] časté otázky a odpovědi – web začíná se šesti návrhy, ať je projde a upraví
- [ ] **místo setkání**: web píše „v Praze, u mě v bytě“ a přesnou adresu pošle až po domluvě – potvrdit
- [ ] **galerie: nahradit pět ukázkových kreseb fotkami z práce** (nebo je smazat, sekce pak
      zmizí) a mít souhlas všech, kdo na nich jsou; potvrdit tři kroky „Jak to probíhá“
- [ ] **Hodinka krásy a prodej na místě**: ověřit u ČOI nebo právníka, jestli se na ni vztahují pravidla pro
      organizované akce (§ 20 až 20c zákona č. 634/1992 Sb. – oznámení předem, zákaz přijmout platbu na akci a 7 dnů
      po smlouvě). Podle výsledku upravit bod „Koupíte, jen když chcete“
- [ ] reference skutečných zákaznic a ke každé jejich souhlas (jméno, text, případně fotka), nejlépe písemně;
      potvrdit větu pod referencemi, že pocházejí od žen, se kterými se osobně setkala
- [ ] logo (PNG nebo SVG s průhledným pozadím)
- [ ] ochrana údajů: jak dlouho uchovává zprávy a údaje zákaznic, komu je předává (účetní, objednávky)
      a zda si zapisuje zdravotní údaje (alergie) – ty potřebují výslovný souhlas

## 7. Zapnutí webu

1. **Web → Nástěnka webu** → klikni na stav *Údržba* a potvrď heslem.
2. Projdi web na telefonu i počítači: menu, kontakt, patička, ochrana osobních údajů.
3. Odkaz pošli do WhatsAppu – náhled má obrázek a popis. Facebook si pamatuje starý náhled, obnoví ho
   [Sharing Debugger](https://developers.facebook.com/tools/debug/).
4. Sitemapu přidej do Google Search Console ([krok 13](setup_hosting.md#13-vyhledávače--sitemap-do-google-search-console)).

## Jak se potom dostane změna na web

- **Texty, fotky, FAQ a kontakty** mění klientka v administraci. Projeví se hned, nic se nenasazuje.
- **Změna kódu:** patch → `git apply` → commit → push → CI zelené → jeden příkaz:

  ```bash
  ./dev.sh release
  ```

  GitHub Actions pak samy zopakují testy, sestaví image, zazálohují databázi, nasadí verzi a ověří ji.
  Když něco selže, server se vrátí na předchozí verzi. Změna potřebuje záznam v
  `api/resources/changelog/changelog.json` ([kapitola 11](deploy_workflow.md#11-běžné-vydání)).
- **Návrat k předchozí verzi:** GitHub → Actions → Release → *Run workflow* → `rollback`.
- **Bezpečnostní opravy balíčků** hlásí workflow *Dependencies* a Dependabot; opraví je
  `./dev.sh deps-fix` a nové vydání. Systém serveru se aktualizuje sám.

## Co se dá změnit bez serveru v repozitáři

| Co | Kde |
|---|---|
| název, popis a náhled při sdílení odkazu | `erp/src/index.html`, obrázek `erp/public/share.png` (1200 × 630) |
| ikona webu před načtením loga | `erp/public/favicon.ico`, `apple-touch-icon.png` |
| nápis na přihlášení a na stránce údržby | `erp/src/assets/images/logos/logo_big.svg` |
| výchozí údaje nové instalace | `api/database/seeders/data`, `api/app/Apps/Web/Database/Seeders/data` |
