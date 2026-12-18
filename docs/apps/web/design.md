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

**Stav:** vzhled jednostránkového webu v barvách značky. Podle úplného brand manuálu zbývá písmo, logo
a skutečné fotky – mění se hlavně tokeny v `theme.css`, ne komponenty.

**Směr:** elegantní klasika – teplá, světlá, vzdušná. Značka není anti-aging, katalog Mary Kay ani
napodobenina luxusu. Texty nikdy nestraší a nezahanbují.

## 1. Kostra stránky

```
[ hlavička – tři záložky u horního okraje: značka | menu sekcí | telefon ]
[ úvod – slogan uprostřed, dlaždice kolem, zespodu zrcadlo s fotkou ]   #uvod       krémová
[ o značce – zrcadlo uprostřed, text a čtyři hodnoty po stranách ]      #o-znacce   růžová
[ služby – široká karta Hodinka krásy zdarma, pod ní mozaika tří karet ] #sluzby     hnědá
[ jak to probíhá – tři kulatá zrcadla, mezi nimi malované šipky ]       #jak-to-probiha  krémová
[ ceník – světlý lístek nad stuhou, na něm kosmetika, jen když něco má ] #cenik      hnědá
[ o mně – text a velká fotka ]                                          #o-mne      krémová
[ galerie – koláž dlaždic, jen když má fotku ]                          #galerie    hnědá
[ reference – karty s fotkou nebo siluetou, jen když nějaké jsou ]      #reference  růžová
[ časté otázky – karty, jen když nějaké jsou ]                          #faq        krémová
[ kontakt – karty nad stuhou, která se sama nakreslí ]                  #kontakt    hnědá
[ patička – značka, provozovatel | copyright, ochrana údajů, přihlášení | autor webu ]
```

- **Pozadí má stránka jedno** a plynule se mění podle čtené sekce (`tone` v `home-sections.ts`, atribut
  `data-tone`). Texty ležící přímo na stránce se přebarví s ním (`--tone-text`, `--tone-soft`), takže jsou
  čitelné v každém okamžiku. Karty (`.card`) mají vlastní světlé pozadí.
- Sousední sekce mají různé pozadí, i když chybí galerie nebo reference (stejné mají O mně a FAQ, jen když chybí
  obojí). Při změně pořadí to ověř.
- Nová sekce = řádek v `HOME_SECTIONS` (kotva, popisek, pozadí) a `<section #section>` v šabloně.
- **Ceník** (`price-list/`): jeden světlý lístek, na jeho horní hraně stojí kosmetika a za ním vede stuha. Skupiny jsou
  ve dvou sloupcích v pořadí z administrace; rozdělí je `price-columns.ts` tak, aby byly co nejvíc stejně vysoké.
  Jediná skupina má užší lístek, do 820 px je vše pod sebou a pod 1240 px stuha není (vedle lístku na ni není místo).
  - Kresbu ke skupině vybírá klientka v administraci (`price-art/`). Nová kresba = klíč v `PRICE_ARTS` a ve
    `WebPriceCategory::ARTS`, `@case` v šabloně a popisek `price_art_*` v překladech administrace.
  - Na konci kratšího sloupce je rada s odkazem na Hodinku krásy (`price_list.tip`, `tip_link`). Když je jeden z textů
    prázdný, rada na webu není. Tlačítko na spodní hraně lístku vede na kontakt.
- **Jak to probíhá** (`steps/`) v menu vlastní položku nemá, při čtení je označená sekce Služby (`partOf`
  v `home-sections.ts`). Texty jsou `home.steps.*`, počet kroků a kresby jsou v kódu.
- **Galerie** (`gallery/`): velikosti dlaždic počítá `collage.ts` – skupiny po dvou až pěti fotkách vyplní vždy celé
  bloky mřížky, takže koláž nemá díru. Klepnutí otevře fotku v okně `<dialog>` (šipky, tah prstem, Esc).
- **Reference** (`references/`): nejvýš tři karty vedle sebe, jedna nebo dvě stojí uprostřed. Pod nimi je povinná věta
  o ověření a tlačítko do kontaktu.
- **Menu je kratší než stránka:** sekce s `partOf` patří k položce jiné sekce (kroky ke Službám, reference ke galerii –
  společná položka „Moje práce“). Když ta druhá na stránce není, dostane vlastní položku.
- **Úvod má jen slogan, jednu větu a nejvýš dvě tlačítka** – nic dalšího do něj nepřidávej. Hlavní je Hodinka krásy
  zdarma (`home.intro.cta_offer`) a vede na svou kartu ve Službách, druhé vede na kontakt. Bez textu nabídky zůstane
  jen kontakt jako hlavní tlačítko.
- **Dolní lišta** na telefonu (`components/contact-bar/`, do 820 px): Zavolat a Napsat. Přijede po opuštění úvodu a
  v kontaktu zmizí; otevřené menu leží nad ní.
- Karta služby dostane tlačítko do kontaktu, když má text `cta` (teď jen Hodinka krásy zdarma).
  Ta má i průběh ve čtyřech bodech (`points`, `hour-course/`; kresby na nakloněných
  dlaždicích, za nimi stuha, která se nakreslí) – vede na ni hlavní tlačítko
  úvodu.
- Ikony (`beauty-icon/`) a kresby (služby, kroky, Hodinka krásy, ceník) jsou vlastní a mají jen barvy značky –
  společné třídy jsou v `shared-styles/drawing.css`.

## 2. Tokeny (`shared-styles/theme.css`)

| Token | Hodnota | Použití |
|---|---|---|
| `--bg` | `#fffdfa` | krémové pozadí stránky, karty a hlavička |
| `--surface` | `#f7f1e7` | dlaždice, karty častých otázek, dráha posuvníku |
| `--surface-2` | `#f1e5e4` | růžové pozadí stránky |
| `--rose` | vínová smíchaná s růžovou | stuha, kresby – jen dekorace, ne text |
| `--text` / `--text-soft` | `#3b2b27` / `#5f4c46` | nadpisy / odstavce |
| `--accent` | `#7b2435` | vínová – **jen** tlačítka, odkazy, označená sekce, rám zrcadla a kresby |
| `--dark`, `--on-dark` | `#3b2b27`, `#f7f1e7` | hnědé pozadí stránky, patička |
| `--max-w`, `--read-w` | 1200 px, 680 px | sloupec obsahu, odstavce |
| `--section-y` | 88–128 px | okraj sekce nahoře a dole |
| `--header-h` | 72 px | výška, kterou hlavička zabírá |

- **Nový hex kód do komponenty nepatří** – použij token, nebo ho přidej do `theme.css`.
- `--section-y` musí zůstat **větší než `--header-h`**: po skoku na kotvu by jinak hlavička zakryla
  nadpis sekce.
- Písmo je Source Sans Pro, dodávané s webem (`src/fonts.css`). Nic se nenačítá z cizích serverů.
- Sdílené stránky (ochrana údajů, 404) používají světlý vzhled – `WEB_PUBLIC_AREA.theme = 'light'`.
- Přihlášení (`shared/styles/auth-form.css`) a stránka údržby (`maintenance-shell.component.css`) mají
  vlastní tokeny se stejnými barvami, protože se vykreslují mimo web. Při změně barvy uprav i je.

## 3. Chování

- **Hlavička** je pořád u horního okraje. Pod čtenou sekcí klouže vínové označení (`aria-current`). Po
  opuštění úvodu se zmenší na 86 % (`transform`, takže se obsah pod ní neposune). Telefon je v ní od
  820 px, když je ve firemních údajích – bez předvolby +420, aby se vešel vedle menu; odkaz i sekce Kontakt mají
  celé číslo. Níž ho nahrazuje dolní lišta.
- Do 1200 px je menu za tlačítkem, které ukazuje název čtené sekce. Zavře ho výběr odkazu i klávesa Esc
  (fokus se vrátí na tlačítko) nebo dotyk vedle menu. Panel se z tlačítka rozbalí, položky přijdou po
  sobě, čárky se otočí v křížek a stránka za menu ztmavne.
- Sekce, pro kterou web ještě nemá text, v menu není (nikdy prázdné políčko). Nový text z patche přidá
  `translations:sync` – lokálně ho spouští `./dev.sh up`, na serveru každé vydání.
- **Posun na kotvu** je plynulý po prvním dotyku nebo stisku klávesy (třída `smooth-sections`); adresa
  otevřená s kotvou začne rovnou u své sekce.
- **Posuvník** má na veřejném webu barvy značky (třída `public-web` od `WebLayoutComponent`,
  `src/styles.css`); administrace a přihlášení mají svůj.
- Odpovědi FAQ jsou `<details>` – fungují z klávesnice a bez skriptu. Odpověď se plynule rozbalí a sbalí.

### Pohyb (bez knihovny)

| Co | Kde |
|---|---|
| Zrcadlo vyjede z úvodu doprostřed sekce O značce, dlaždice doletí k hodnotám nebo zmizí za ním | `home/opening/` (`appOpeningScene`) |
| **Zip:** bloky služeb, ceníku, O mně, galerie, referencí, FAQ a kontaktu se při scrollování zasouvají ze stran, při scrollování nahoru se zase rozjedou | `reveal/zip.directive.ts` (`appZip` na rodiči, `data-zip` na bloku) |
| Blok se vynoří, když je vidět; pořadí ve skupině určuje `--i` | `reveal/reveal.directive.ts` (`appReveal`) |
| Nadpis přichází po slovech | `reveal/reveal-words.directive.ts` (`[appRevealWords]`) |
| Kroky přijdou po sobě: prstenec zrcadla se uzavře, kresba se vynoří a rtěnka (štětec) namaluje šipku k dalšímu | `home/steps/steps-section.component.css` |
| Ceník: za lístkem se protáhne stuha, kosmetika vyskočí na jeho hranu a tečky se dokreslí k cenám; sloupce se zasouvají uvnitř lístku | `home/price-list/price-list-section.component.css` |
| Fotka v dlaždici se usadí z přiblížení | `home/gallery/gallery-section.component.css` |
| Odpověď FAQ se rozbalí a sbalí, i když na ni návštěvnice klepne znovu uprostřed pohybu | `home/faq/smooth-details.directive.ts` (`appSmoothDetails`) |

- Blok zipu přijíždí ze strany, na které leží; bloky přes celou šířku se střídají. Na místě je, jakmile je ve spodní
  třetině obrazovky. Úvod a O značce zip nemají (rozhodl vlastník 17. 12. 2026).
- Scény vázané na scroll (zrcadlo, zip) sdílejí `reveal/smooth-scroll.ts`.
- Mění se jen `transform`, `opacity` a `clip-path`, u slov nadpisu krátce `filter`, u odpovědi FAQ výška. Stránka se nikde
  nepřipíná a kolečko myši se nepřebírá. Nic se nehýbe samo déle než pár vteřin.
- **Omezený pohyb** v systému: vše stojí na svém místě, dlaždice v úvodu nejsou a hodnoty mají vlastní ikony.
- `animation` s vlastními `@keyframes` piš mimo `@media` – uvnitř jim Angular nedá jméno komponenty a nespustí se. Omezený
  pohyb ji potom vypne (`animation: none`).
- Nadpis s `[appRevealWords]` nesmí mít v šabloně jiný obsah. Vizuální editor s ním funguje.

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
- [ ] Označení v menu sedí při scrollování i po kliknutí; po úvodu se hlavička zmenší.
- [ ] S omezeným pohybem (DevTools → Rendering) je celý obsah vidět a nic se nehýbe.
- [ ] Menu, FAQ a odkazy jdou ovládat z klávesnice.
- [ ] FAQ bez otázek, prázdná galerie a reference bez souhlasu: sekce ani jejich odkaz v menu nejsou; reference bez galerie mají
      vlastní položku.
- [ ] Web neuloží žádné cookies a nevolá cizí servery.
