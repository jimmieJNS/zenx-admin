<?php
/**
 * @license GNU General Public License v2.0
 */
return [
    'pluginVersion' => 'v1.0.1',
    'pluginName' => 'zenX Admin',
    'pluginDescription' => 'Modern admin skin for Zen Cart: color preset themes plus your own primary/accent colors, light/dark mode remembered per admin, bigger touch targets, and dashboard cards (7-day orders/sales, low stock, recent orders). Non-destructive overlay - turn it off and the stock admin is back, except for a guarded Zen Books shortcut pill in the top header when the Zen Books plugin is also installed (signed-in admins with permission to open Zen Books only; it shows even with the skin off). Uninstalling zenX Admin removes everything, including saved preferences (see README).',
    'pluginAuthor' => 'zenX',
    'pluginId' => 0,
    'zcVersions' => ['v220', 'v221', 'v222'],
    'changelog' => 'v1.0.1 2026-12-16: fix fresh install (table constant), settings-form security-token check, array-shaped fields no longer fatal, dashboard widgets can be turned off and show independently of dashboard cards, clean uninstall (grants, preferences table and generated login stylesheet removed), settings page granted to Superuser profile only on install, store currency symbol on dashboard, zip ships as zc_plugins/JnsAdminSkin/v1.0.1. v1.0.0 2026-12-12: initial release',
    'github_repo' => 'https://github.com/jimmieJNS/zenx-admin',
    'pluginGroups' => [],
];
