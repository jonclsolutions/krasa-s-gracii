<?php

/**
 * @file roles.php
 * @path api/app/Apps/Web/Database/Seeders/data/roles.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Role of the owner of the website (the client), added once to a new installation: the
 *   texts, photos, FAQ and maintenance of the website, the company details, the social networks and the
 *   privacy policy. No accounts, roles, logs, security monitoring or system status - these stay with
 *   the sysadmin. Always with the two-factor sign-in.
 * @usage WebBaseDataSeeder::addRoles(); the sysadmin gives the role to the account of the client
 *   (Core → Účty) and may change it there.
 */

return [
    [
        'role_name'       => 'Správce webu',
        'description'     => 'Majitelka webu: texty, fotky, FAQ, údržba webu, firemní údaje, sociální sítě a ochrana osobních údajů.',
        'forces_2fa'      => true,
        'permission_keys' => [
            'core-view-welcome-page', 'view-core',
            'core-legal-config-view', 'core-legal-config-create', 'core-legal-config-update', 'core-legal-config-delete',
            'core-legal-documents-view', 'core-legal-documents-update',
            'view-web', 'web-welcome-page-view', 'web-view-dashboard', 'web-set-maintenance-mode',
            'web-edit-website-view', 'web-edit-website-update',
        ],
    ],
];
