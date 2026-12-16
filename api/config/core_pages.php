<?php
/**
 * @file core_pages.php
 * @path config/core_pages.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description The optional pages of the core this repository has: true = on, false = the page
 *   does not exist for the installation - its API answers 404 (middleware `core.page`), its
 *   permissions are not offered to a role and its page of the manual is hidden. The code stays, so a
 *   small website of a client shares the same core as the platform.
 *   - calendar:  Core → Kalendář (agenda and the personal events),
 *   - apps:      Core → Aplikace (the status and the maintenance switch stay on the dashboards),
 *   - languages: Core → Jazyky; false = everything is only in Czech - no other language of the
 *     public pages (their addresses have no language prefix: /sluzby, not /cs/sluzby), no window
 *     "Jazyky" of the texts and no language switch of the administration,
 *   - cookies:   the cookie bar with the records of the consents, the cookie policy and Google
 *     Analytics of the company profile; false = the website must set no cookie that needs a consent,
 *   - terms:     the terms and conditions among the legal documents.
 * @note A choice of the REPOSITORY, not of one server (no .env): the frontend is built with the same
 *   values - change both files together, erp/src/app/core/config/core-pages.ts (CorePagesTest
 *   compares them).
 * @dependencies App\Support\CorePages
 */

return [
    'calendar'  => false,
    'apps'      => false,
    'languages' => false,
    'cookies'   => false,
    'terms'     => false,
];
