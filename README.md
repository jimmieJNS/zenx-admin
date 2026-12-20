# zenX Admin

A modern skin for the Zen Cart admin: color themes, your own colors,
light/dark mode, and dashboard cards - without touching core files.

Version 1.0.7, for Zen Cart 2.2.0 - 2.2.2.
Download: Zen Cart Plugins Library (zenX Admin, latest release). Support: the zenX Admin support thread on the Zen Cart forum (linked from the Library listing).

## What it does

- **Color themes:** Navy, Teal, Burgundy, Forest, Charcoal, Purple, Slate -
  plus a **Custom** theme with primary + accent color pickers.
- **Per admin:** every admin login saves its own theme, colors, and mode.
- **Light / dark mode**, remembered per admin.
- **Menu position**: left sidebar, right sidebar, top bar, or bottom bar, per admin.
- **Header/topbar style**: Gradient (default), Solid, Glass, Minimal, or Dark, per admin.
- **Dashboard cards** on the admin home: orders/sales (7 days),
  low-stock count, recent orders. (The stock dashboard already shows
  orders/sales/new customers today, so those are not repeated.)
- **Bigger buttons and touch targets**, cleaner tables, forms, and menus.
- **Non-destructive:** it is a CSS/JS overlay scoped to a body class.
  Turn the skin off and the stock admin is back - with one exception:
  if the zenX Zen Books plugin is also installed, its header shortcut pill
  (below) stays visible even with the skin off, for signed-in admins
  whose profile may open zenX Zen Books (`check_page()`). Uninstalling
  zenX Admin removes everything, including everyone's saved
  preferences (see Uninstall below).
- **zenX Zen Books shortcut:** when the zenX Zen Books plugin is installed, a pill
  labeled **zenX Zen Books** sits in the admin top header for quick access.
  It only appears for signed-in admins whose profile is allowed to open
  the zenX Zen Books page (checked with `check_page()`), and it shows even if
  that admin has the skin switched off. Without zenX Zen Books installed,
  no button is added and nothing changes.

## Install

1. Unzip the package and copy its `zc_plugins/ZenxAdminSkin` folder
   into your store's `zc_plugins/` folder, so the plugin sits at
   `zc_plugins/ZenxAdminSkin/v1.0.7/` .
2. Admin > Modules > Plugin Manager > zenX Admin > Install.
3. Admin > Tools > zenX Admin - pick your theme/colors/mode, Save.

Install grants the settings page to the **Superuser** profile only,
because that page can also change the store-wide login background.
If every admin should set their own colors, a superuser can grant
their profiles access in Admin > Tools > Admin Profiles.

## Upgrade

Copy the new version folder into `zc_plugins/ZenxAdminSkin/` (for
example `zc_plugins/ZenxAdminSkin/v1.0.7/` alongside the old one), then
Admin > Modules > Plugin Manager > zenX Admin > Upgrade when
prompted. Upgrading runs the same idempotent schema step as
installing and preserves every admin's saved preferences and the
existing settings-page profile permissions. No external service is
contacted. Once the upgrade is verified, the old version folder can
be deleted.

Installing (and upgrading) is the only time the plugin touches the
database schema: it creates its preferences table if needed and adds
any missing columns, preserving existing saved preferences. Normal
admin page loads never run schema changes.

## Uninstall

Admin > Modules > Plugin Manager > zenX Admin > Uninstall removes
**everything** zenX Admin added:

- the Tools > zenX Admin page registration and every profile grant
  for it,
- the preferences table - **every admin's saved theme, colors and
  mode are deleted**, and
- the generated login-background stylesheet in the plugin folder.

The skin and the zenX Zen Books header pill stop showing. Saved colors
cannot be recovered after uninstalling; reinstalling starts everyone
from the defaults. After uninstalling, remove the plugin folder
`zc_plugins/ZenxAdminSkin/` to finish.

## License

Licensed under the **GNU General Public License v2.0** - see [LICENSE](LICENSE).

## Layout
Completely different from stock: menu where you want it - left sidebar (default), right sidebar, top bar, or bottom bar, per admin in Tools > zenX Admin (the stock menu, moved - same links and permissions, sections that fly out to the right on hover like a mega menu - the sidebar list never moves, long sections go two columns and scroll inside the panel (click still works on touch, inline accordion on mobile), collapse button, off-canvas on mobile), modern topbar with pill search boxes and a per-admin header style (Gradient default, Solid, Glass, Minimal, or Dark - Tools > zenX Admin) (responsive: brand ellipsizes, Home/Storefront go icons-only, then timezone/date drop at narrow widths so the searches never clip under the date), new dashboard (today + 7-day cards, low stock, recent orders; stock KPI bars hidden, chart/status zones restyled). Color presets/custom colors and light/dark still apply. Skin off = stock admin, apart from the zenX Zen Books header shortcut when zenX Zen Books is installed (see above).

Dashboard: zenX cards on top (stock colored KPI bars hidden - they duplicate the cards); sales chart, Orders by Status, recent-orders table and bottom widgets are kept and restyled as zenX panels in your theme colors. Tools > zenX Admin has a toggle to hide those panels for a clean cards-only dashboard (recent orders list then shows under the cards, so nothing is lost or duplicated).
Top Sellers widget rows are compact: 48px square-cropped thumbnails (tall plank photos no longer stretch the panel) and sold quantities are rounded to whole numbers.

Dashboard widgets are choosable per admin (tax set-aside, house credit, low stock, recent customers, quick links) with Cards / List / Compact styles, filling the blank middle of the admin home. They show independently of the dashboard cards - turning cards off does not hide the widget panels.

Categories/Products listing is restyled too: gradient table header, square
thumbnails, status pills, pill action buttons, card-style search/filter bar.

Product edit page is redesigned too: fields regrouped into section
cards (Basics, Pricing, Inventory & IDs, Description, Images,
Shipping, More fields) with a sticky section nav and sticky save
bar, square image preview, and price/cost fields highlighted.
It is a DOM regroup of the stock form - field names and saving are
unchanged. Light mode is the default; dark mode has high-contrast
labels, legends, panels, and filter bars.

- Redesign covers all remaining admin pages: Orders list/detail, Customers, Configuration, Modules, Reports, and generic tables/forms, in the same zenX style with dark-mode contrast. Plugin admin pages match too: zenX Zen Books, House Credit, Time Clock, Template Settings and Additional Images get the same cards/tables/buttons in light and dark (print pages like Printable Catalog and barcode label sheets stay white for printing).

Admin login: the sign-in and password-forgotten screens get the zenX look too - gradient background, rounded card with gradient strip, pill inputs, gradient button (default navy/accent, since nobody is signed in yet to load per-admin colors). Disabling the plugin restores the stock login.

Login screen background: Tools > zenX Admin - zenX Splash (big zenX watermark, default), Gradient, Plain light, or Dark. This one setting is global (nobody is signed in yet when the login screen shows); all other settings are per admin login.

No flash of stock admin: the skin (colors, light/dark, menu position, topbar style) is applied in the page head before first paint, the page stays covered behind a zenX background while it loads (even slow pages like Categories/Products), and it is revealed only once the sidebar layout is finished - page-to-page navigation goes straight to the zenX look.

Session timeout popup: the "Are you still there?" inactivity warning and the logged-out notice are restyled in the zenX look (gradient title, readable light/dark body, pill Continue Longer / Logout Now buttons) instead of the stock red/white alert.

## Upgrading from v1.0.2 or earlier (plugin renamed in v1.0.3)

Copy the `ZenxAdminSkin` folder into `zc_plugins/`, then install **zenX Admin** v1.0.7 from Admin > Plugins > Plugin Manager. Do not uninstall the old plugin first. The installer migrates the old registration, admin page and profile grants; configuration keys, settings and data are unchanged. Once v1.0.3 shows installed and enabled, delete the old plugin folder from `zc_plugins/`.