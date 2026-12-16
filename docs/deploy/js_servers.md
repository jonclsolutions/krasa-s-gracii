<!--
  @file js_servers.md
  @path docs/deploy/js_servers.md
  @project JS web-platform
  @author JS
  @created 2026
  @description Connecting this installation to JS Servery of the central installation (in Czech): the
    report of the system status, the three values in .env, a new key, disconnecting, troubleshooting.
  @dependencies api/app/Support/SystemStatus/StatusReporter.php, api/config/system_status.php,
    deploy/vps/deploy.sh (report-to), deploy/vps/provision.sh (step 8)
-->

# JS Servery – připojení k centrále

Server klientky posílá po každém běhu **Stavu systému** (každých 10 minut,
[system_status.md](system_status.md)) podepsané hlášení na centrálu **jonclsolutions.com**. Tam ho
aplikace **JS Servery** ukáže v přehledu serverů a pošle e-mail, když má server problém nebo zmlkne.

> Aplikace JS Servery je jen na centrále (repozitář web-platform), v tomto repozitáři není.
> **Centrála se na server nikdy nepřipojuje a nic na něm nespouští** – jen přijímá hlášení.
> Hlášení je jen technické (stav, kódy a čísla kontrol, verze) – žádné osobní údaje.

## Připojení

Na serveru se do `/srv/app/.env` dostanou tři řádky `STATUS_REPORT_URL`, `STATUS_REPORT_ID`
a `STATUS_REPORT_KEY`.

**Nový server:** `deploy/vps/provision.sh` to udělá v kroku 8 – server přidáš na centrále a tři
řádky vložíš do skriptu (skrytý vstup).

**Server, který už běží:**

1. Na centrále **JS Servery → Servery → Přidat server**: název klientky a doména (bez `https://`).
   Okno **Klíč serveru** nech otevřené, klíč se ukáže jen teď.
2. Na **svém počítači** spusť příkaz z okna (**Kopírovat příkaz**):
   ```bash
   ssh -t deploy@<domena> /srv/app/deploy.sh report-to
   ```
3. V okně klikni na **Kopírovat řádky**, vlož je do čekajícího terminálu, pak **Enter**
   a **Ctrl+D**. Skript hodnoty zkontroluje, zapíše do `.env`, restartuje kontejnery a pošle první
   hlášení.
4. Okno zavři (**Hotovo**) a aktualizuj kopii `.env` v Bitwardenu.

> Klíč nikdy neposílej e-mailem ani chatem a nedělej screenshot okna s klíčem.

## Nový klíč a odpojení

- **Nový klíč** (únik `.env`, ztracený klíč): na centrále v detailu serveru **⋯ → Nový klíč**, pak
  kroky 2–4 znovu.
- **Odpojení:** na serveru vyprázdni `STATUS_REPORT_URL`, restartuj kontejnery
  (`cd /srv/app && docker compose up -d`) a na centrále server smaž.

## Když to nejde

| Vidíš | Co s tím |
|---|---|
| `Could not resolve hostname …` | Příkaz spouštíš na serveru – `exit` a znovu na svém počítači |
| `'xterm-kitty': unknown terminal type` | Na serveru `export TERM=xterm-256color` |
| `STATUS_REPORT_URL must be https://…/api/js-servers/report` | Do terminálu se nevložily řádky – znovu **Kopírovat řádky** a příkaz |
| `this installation already reports to JS Servery as srv_…` | Server je už připojený jako jiný záznam. Odpověz `y` jen když ho chceš opravdu přepojit (bez terminálu `report-to --replace`) |
| Server na centrále pořád „Zatím nehlásí“ | Core → Stav systému → kontrola **Hlášení na centrálu** řekne proč; na centrále detail serveru ukáže **Poslední odmítnuté hlášení** |
| Odmítnuto kvůli času | Hodiny serveru se rozcházejí o víc než 5 minut – `timedatectl` (NTP musí být zapnuté) |

Po opravě: `docker compose exec app php artisan system:check` – hlášení odejde hned.
