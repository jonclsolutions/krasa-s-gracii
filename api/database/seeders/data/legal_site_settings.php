<?php
/**
 * @file legal_site_settings.php
 * @path api/database/seeders/data/legal_site_settings.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Default company details of a new installation (legal_site_settings, singleton
 *   row): PLACEHOLDERS - visible at once as "to be filled in" (admin → Firemní profil). The public footer, contact page and FAQ render only when this row exists.
 *   example.com is a domain reserved for examples (RFC 2606) - no real mailbox.
 * @note The tagline is the slogan of the brand in Czech, the only language of this website. The VAT ID
 *   is switched off - switch it on in the admin for a VAT payer.
 *   The copyright line is a text of the applications (`footer.copyright_text`), not seeded here.
 * @note No Google Analytics ID: analytics may run only with consent and only once the operator
 *   sets their own ID. The logo is set by BaseDataSeeder (copied default logo).
 */

return [
    'company_name'        => 'Jméno a příjmení',
    'ico'                 => '00000000',
    'dic'                 => null,
    'google_analytics_id' => null,
    'brand_tagline'       => 'Krása nemá věk, má jen svůj příběh.',
    'brand_tagline_i18n'  => ['cz' => 'Krása nemá věk, má jen svůj příběh.'],
    // the mailbox of the installation (MAIL_REPLY_TO_ADDRESS, info@<domain>) - visible on the maintenance page
    'contact_email'       => config('mail.default_reply_to.address') ?: 'info@example.com',
    'contact_phone'       => null,
    'address'             => 'Ulice 1, 100 00 Město',
    'hidden_fields'       => ['google_analytics_id', 'dic'],
];
