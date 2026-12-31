<?php
/**
 * @license GNU General Public License v2.0
 */
return [
    'pluginVersion' => 'v1.0.52',
    'pluginName' => 'zenX Admin',
    'pluginDescription' => 'Modern admin skin for Zen Cart: color preset themes plus your own primary/accent colors, light/dark mode remembered per admin, bigger touch targets, and dashboard cards (7-day orders/sales, low stock, recent orders), and a per-admin Favorites menu - pin the modules/pages you use most to the top of the admin menu with the star beside any menu link, or manage/reorder them on the Favorites tab in Tools > zenX Admin. Non-destructive overlay - turn it off and the stock admin is back, except for the admin search box in the top header, the floating Help/Map bubble, and a guarded Zen Books shortcut pill in the top header when the Zen Books plugin is also installed (signed-in admins with permission to open Zen Books only; it shows even with the skin off). Uninstalling zenX Admin removes everything, including saved preferences (see README).',
    'pluginAuthor' => 'zenX',
    'pluginId' => 3102,
    'minZcVersion' => '2.0.0',
    'zcVersions' => ['v200', 'v201', 'v202', 'v210', 'v211', 'v220', 'v221', 'v222', 'v223'],
    'changelog' => 'v1.0.52 2026-12-30: new Tools > zenX House Cleaning page (data retention): per-module archive/purge days, purge switch default OFF, export before purge, defaults beside fields, dry-run counts, never-purge list, audit log, cron-ready runner. Installing deletes nothing. v1.0.51 2026-12-30: Help / Map is a floating bubble on every admin page (bottom-right above order alerts by default, or bottom-left), draggable, x hides it for the session; bubble on/off and position settings in Tools > zenX Admin > Search & Map. Header Help / Map pill removed and the admin search box keeps a usable width with readable placeholder on one header row. v1.0.50 2026-12-30: top header stays on one row at desktop widths - the admin search box shrinks to fit and Help / Map sits inline, so alert banners below the header are never covered; narrow widths wrap cleanly with page padding matched to the real header height. v1.0.49 2026-12-30: admin search box in the top header (Ctrl+K) finds modules, pages, tabs and settings by plain words, permission-filtered; new Tools > zenX Admin Help / Map page lists everything your login may open, grouped by menu, filterable and printable. Search/map on-off, placeholder, max results and extra keywords are settings in Tools > zenX Admin > Search & Map. v1.0.48 2026-12-30: direct-access guards on plugin PHP files (typing a plugin file URL now shows Illegal Access instead of a server error). v1.0.47 2026-12-29: with the menu at the bottom, save buttons stay above the bar; with the menu at the top, long menus scroll inside the window. Added a Repair settings table button and fixed several pale texts, printing and the live preview.',
    'pluginGroups' => [],
];
