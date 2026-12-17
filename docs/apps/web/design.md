<!--
  @file design.md
  @path docs/apps/web/design.md
  @project JS web-platform
  @author JS
  @created 2026
  @description Vzhled veřejného webu Krása s grácií: kostra stránky, barvy, rozměry, přístupnost a výkon
    a kde se co mění.
  @dependencies apps/web/public/shared-styles/theme.css (tokeny), apps/web/public/shared-styles/section.css,
    CSS guide (docs/frontend/css.md)
-->

# Vzhled veřejného webu

**Stav:** funkční kostra v barvách značky. Finální vzhled podle brand manuálu (písma, logo, fotky, detaily)
se dělá až nad ní – mění se hlavně tokeny v `theme.css`, ne komponenty.

**Směr:** elegantní klasika – teplá, světlá, vzdušná. Značka není anti-aging, katalog Mary Kay ani
napodobenina luxusu. Texty nikdy nestraší a nezahanbují.

## 1. Kostra stránky

```
[ hlavička – drží se nahoře: logo + název značky | menu sekcí ]
[ úvod – slogan, dvě tlačítka, fotka ]
[ o značce – text a čtyři hodnoty ]        #o-znacce
[ služby – tři sloupce ]                   #sluzby
[ o mně – fotka a text ]                   #o-mne
[ časté otázky – jen když nějaké jsou ]    #faq
[ kontakt – telefon, e-mail, sítě ]        #kontakt
[ patička – značka, provozovatel | copyright, ochrana údajů, přihlášení ]
```

- Pozadí sekcí se střídá (`--bg` / `--surface`), kontakt má `--surface-2`, patička `--dark`.
- Nadpis sekce je vlevo a říká, o co jde. Nad nadpisy nejsou štítky.

## 2. Tokeny (`shared-styles/theme.css`)

| Token | Hodnota | Použití |
|---|---|---|
| `--bg` | `#fffdfa` | pozadí stránky a hlavičky |
| `--surface` | `#f7f1e7` | krémové sekce |
| `--surface-2` | `#f1e5e4` | růžová sekce kontaktu |
| `--text` / `--text-soft` | `#3b2b27` / `#5f4c46` | nadpisy / odstavce |
| `--accent` | `#7b2435` | vínová – **jen** tlačítka, odkazy a označená sekce |
| `--dark`, `--on-dark` | `#3b2b27`, `#f7f1e7` | patička |
| `--max-w`, `--read-w` | 1120 px, 680 px | sloupec obsahu, odstavce |
| `--section-y` | 88–128 px | okraj sekce nahoře a dole |
| `--header-h` | 72 px | výška hlavičky |

- **Nový hex kód do komponenty nepatří** – použij token, nebo ho přidej do `theme.css`.
- `--section-y` musí zůstat **větší než `--header-h`**: po skoku na kotvu by jinak hlavička zakryla
  nadpis sekce.
- Písmo je Source Sans Pro, dodávané s webem (`src/fonts.css`). Nic se nenačítá z cizích serverů.
- Sdílené stránky (ochrana údajů, 404) používají světlý vzhled – `WEB_PUBLIC_AREA.theme = 'light'`.
- Přihlášení (`shared/styles/auth-form.css`) a stránka údržby (`maintenance-shell.component.css`) mají
  vlastní tokeny se stejnými barvami, protože se vykreslují mimo web. Při změně barvy uprav i je.

## 3. Chování

- Menu je do 900 px za tlačítkem. Zavře ho výběr odkazu i klávesa Esc (fokus se vrátí na tlačítko).
- Posun na kotvu je plynulý jen na hlavní stránce a jen bez omezeného pohybu (`src/styles.css`).
- Odpovědi FAQ jsou `<details>` – fungují z klávesnice a bez skriptu.
- Web nemá vlastní animace ani knihovnu pohybu.

## 4. Přístupnost a právo

- Kontrast textu je aspoň 4,5 : 1 na všech pozadích. Při změně tokenu ho přepočítej.
- Dotykové plochy odkazů a tlačítek mají aspoň 44 px, na klávesnici je vidět rámeček fokusu.
- Fotka má popis v Textech webu (`photo_alt`), loga a ikony jsou dekorace (`alt=""`).
- **Bez cookies a měření:** kdo by přidal nástroj, který ukládá cookies nebo načítá cizí skript, musí
  nejdřív vrátit lištu a souhlas.

## 5. Vyhledávače

- `/sitemap.xml` a `/robots.txt` generuje API (`PublicSeoController`). Nová adresa = cesta
  v `sitemapPaths()` manifestu `WebApp`; kotvy do sitemap nepatří.
- Titulek v prohlížeči se mění v Textech webu → Názvy stránek.
- Popis pro vyhledávače a **náhled při sdílení** (název, text, obrázek `erp/public/share.png`) jsou přímo
  v `erp/src/index.html`, protože roboti sociálních sítí nespouštějí skripty. Doménu doplní kontejner
  `proxy` při startu (`%SITE_ORIGIN%`).
- Stránka, která do výsledků nepatří, má v routě `data: { [SEO_NOINDEX_DATA]: true }`.
- Odkaz musí být skutečné `<a routerLink>`.

## 6. Kontrola před vydáním

- [ ] 1440, 1024 a 390 px bez vodorovného posunu.
- [ ] Každý odkaz menu dojede na nadpis své sekce, i při otevření adresy s kotvou.
- [ ] Menu, FAQ a odkazy jdou ovládat z klávesnice.
- [ ] FAQ bez otázek: sekce ani odkaz v menu nejsou.
- [ ] Web neuloží žádné cookies a nevolá cizí servery.
