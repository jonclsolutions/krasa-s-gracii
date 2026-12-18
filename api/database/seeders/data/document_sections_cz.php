<?php
/**
 * @file document_sections_cz.php
 * @path api/database/seeders/data/document_sections_cz.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Default TEMPLATE of the privacy policy (gdpr) in Czech for a website that only presents
 *   a person and her services: no form, no registration, no cookies and no measuring of the visits -
 *   visitors call or write themselves. Used in a repository only in Czech (config/core_pages.php,
 *   `languages` off) instead of the English templates (document_sections.php); no other document.
 * @note TEMPLATE, NOT LEGAL ADVICE: it is a DRAFT - visitors see nothing until a version is published
 *   (admin → Právní dokumenty → Vydat novou verzi). The placeholders in square brackets are filled
 *   from the company profile; [Commercial register entry] and [Hosting provider] have no source there,
 *   so the document cannot be published until the operator writes them - and checks the rest
 *   against what she really does with the data (retention, recipients).
 * @note The facts of the website come from the code: the security log keeps the IP address of
 *   suspicious requests for 90 days (CoreSecuritySetting; a confirmed attack until it is closed),
 *   the backups 14 days on the server (BACKUP_KEEP_DAYS) and at most 30 in the copy. A change of
 *   them must be written here and published as a new version.
 * @note Format of the texts: an empty line = a paragraph, a line starting with "- " = a bullet,
 *   [text](https://…) = a link (parseLegalText). Structure: slug => list of [heading, content].
 */

return [
    'gdpr' => [
        ['Kdo odpovídá za vaše údaje', <<<'TXT'
            Správcem osobních údajů je [Company name], IČO [Company ID], sídlo [Registered office], [Commercial register entry] (dále jen „správce“).

            S dotazy k osobním údajům pište na [Contact e-mail] nebo volejte [Phone]. Pověřenec pro ochranu osobních údajů není jmenován, protože to zákon v tomto případě nevyžaduje.

            Údaje se zpracovávají podle nařízení Evropského parlamentu a Rady (EU) 2016/679 (GDPR) a zákona č. 110/2019 Sb., o zpracování osobních údajů.
            TXT],
        ['Jaké údaje se zpracovávají a proč', <<<'TXT'
            Na tomto webu není žádný formulář ani registrace. Správce má vaše údaje jen tehdy, když se sami ozvete, a v malém rozsahu je ukládá zabezpečení webu.

            - Když napíšete nebo zavoláte: jméno, e-mail, telefon a to, co správci sdělíte. Účel: odpověď, domluva termínu a poskytnutí služby. Právní základ: jednání o smlouvě a její plnění (čl. 6 odst. 1 písm. b) GDPR), u obecných dotazů oprávněný zájem na jejich vyřízení (čl. 6 odst. 1 písm. f) GDPR).
            - Když si službu nebo zboží objednáte: údaje nutné pro doklad a jeho evidenci. Účel: účetní a daňové povinnosti. Právní základ: právní povinnost (čl. 6 odst. 1 písm. c) GDPR).
            - Když napíšete přes sociální síť: vaše zpráva a jméno profilu. Účel a právní základ jsou stejné jako u e-mailu. Provozovatel sociální sítě zpracovává údaje také sám, podle vlastních pravidel.
            - Když souhlasíte se zveřejněním své reference: jméno, text a případně fotka. Účel: ukázat zkušenosti zákaznic na tomto webu. Právní základ: váš souhlas (čl. 6 odst. 1 písm. a) GDPR). Souhlas můžete kdykoli odvolat, reference se potom z webu smaže.
            - Když souhlasíte se zveřejněním fotografie, na které jste: fotografie a případně její popis. Účel: ukázat práci správce na tomto webu. Právní základ: váš souhlas (čl. 6 odst. 1 písm. a) GDPR). Souhlas můžete kdykoli odvolat, fotografie se potom z webu smaže.
            - Při ochraně webu: IP adresa, čas, adresa stránky a typ prohlížeče, a to jen u podezřelých požadavků (například pokus o průnik). Účel: bezpečnost webu. Právní základ: oprávněný zájem na zabezpečení (čl. 6 odst. 1 písm. f) GDPR).

            Údaje sdělujete dobrovolně. Bez kontaktu na vás ale správce nemůže odpovědět ani domluvit službu. Neposílejte prosím údaje o svém zdraví, pokud nejsou pro domluvenou službu nutné.
            TXT],
        ['Cookies a měření návštěvnosti', <<<'TXT'
            Veřejné stránky neukládají do vašeho zařízení žádné cookies a návštěvnost se neměří. Proto se vás web na souhlas neptá.

            Nezbytné cookies používá jen přihlášení do administrace webu, které je určené správci.
            TXT],
        ['Jak dlouho se údaje uchovávají', <<<'TXT'
            - Zprávy a hovory, ze kterých nevznikla spolupráce: nejdéle 1 rok od poslední zprávy.
            - Údaje o poskytnutých službách: po dobu spolupráce a 3 roky po jejím skončení (obecná promlčecí lhůta).
            - Reference a fotografie na webu: do odvolání souhlasu, nebo než je správce odebere.
            - Účetní a daňové doklady: po dobu, kterou ukládá zákon (obvykle 5 až 10 let).
            - Bezpečnostní záznamy webu: 90 dní, záznam potvrzeného útoku do jeho uzavření a 90 dní poté.
            - Zálohy webu: nejdéle 30 dní, potom se přepíšou.

            Po uplynutí této doby se údaje smažou.
            TXT],
        ['Kdo může údaje dostat', <<<'TXT'
            Správce údaje neprodává a nepředává je pro reklamu. V nutném rozsahu k nim mají přístup:

            - provozovatel hostingu webu: [Hosting provider],
            - poskytovatel e-mailové schránky a technická správa webu,
            - účetní nebo daňový poradce,
            - úřady, soudy a policie, pokud to ukládá zákon.

            Přihlašovací stránku administrace chrání před roboty služba Cloudflare Turnstile (Cloudflare, Inc.). Na ostatních stránkách webu se nepoužívá.

            Mimo Evropský hospodářský prostor se údaje předávají jen tehdy, když je zajištěna jejich ochrana podle GDPR (rozhodnutí o odpovídající ochraně nebo standardní smluvní doložky).
            TXT],
        ['Jaká máte práva', <<<'TXT'
            Podle GDPR máte právo:

            - na přístup ke svým údajům a jejich kopii (čl. 15),
            - na opravu nepřesných údajů (čl. 16),
            - na výmaz (čl. 17),
            - na omezení zpracování (čl. 18),
            - na přenositelnost údajů (čl. 20),
            - kdykoli odvolat souhlas, který jste dali (čl. 7 odst. 3),
            - vznést námitku proti zpracování na základě oprávněného zájmu (čl. 21).

            Stačí napsat na [Contact e-mail]. Odpověď dostanete bez zbytečného odkladu, nejpozději do jednoho měsíce. K automatizovanému rozhodování ani profilování nedochází.

            Stížnost můžete podat u Úřadu pro ochranu osobních údajů: Pplk. Sochora 27, 170 00 Praha 7, telefon +420 234 665 111, e-mail posta@uoou.gov.cz, [uoou.gov.cz](https://uoou.gov.cz).
            TXT],
        ['Jak jsou údaje chráněné', <<<'TXT'
            Spojení s webem je šifrované (HTTPS). Do administrace se přihlašuje heslem a druhým ověřením, přístup má jen správce a technická správa webu. Software webu se pravidelně aktualizuje a data se zálohují.
            TXT],
        ['Změny tohoto dokumentu', <<<'TXT'
            Aktuální znění je vždy na této stránce spolu s datem, od kterého platí.
            TXT],
    ],
];
