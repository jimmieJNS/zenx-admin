# zenX Admin - Instructions

## Install

1. Unzip the package and copy its `zc_plugins/ZenxAdminSkin` folder
   into your store's `zc_plugins/` folder, so the plugin sits at
   `zc_plugins/ZenxAdminSkin/v1.0.15/` .
2. Admin > Modules > Plugin Manager > zenX Admin > Install. This creates
   the `<prefix>zenx_admin_skin_prefs` table if needed and registers
   Tools > zenX Admin for the Superuser profile only (that page can
   change the store-wide login background). Grant other profiles in
   Admin > Tools > Admin Profiles if every admin should set their
   own colors.
3. Admin > Tools > zenX Admin - pick your theme/colors/mode on the Appearance tab (Layout and Dashboard tabs hold the rest), Save.

Download: Zen Cart Plugins Library (zenX Admin, latest release). Support: the zenX Admin support thread on the Zen Cart forum (linked from the Library listing).

## Upgrade

Copy the new version folder into `zc_plugins/ZenxAdminSkin/` (for
example the new version folder alongside the old one), then Plugin Manager >
zenX Admin > Upgrade when prompted. The schema step is idempotent (adds
missing columns only) and preserves saved preferences and existing
profile permissions. No external
service is contacted; the optional zenX Zen Books / House Credit dashboard
widgets only read those plugins' tables when they exist.

## Pick your colors

1. Admin > **Tools > zenX Admin**.
2. **Skin on** - uncheck to go back to the stock admin look. (One
   exception: if the zenX Zen Books plugin is installed, its **zenX Zen Books**
   shortcut pill stays in the top header even with the skin off - see
   Notes below.)
3. Pick a **theme** swatch (Navy, Teal, Burgundy, Forest, Charcoal,
   Purple, Slate), or pick **Custom** and choose your own
   **primary** (header/table headings) and **accent** (buttons/links) colors.
4. **Light** or **Dark** mode.
5. **Dashboard cards** - orders/sales (7 days) and low-stock cards plus
   recent orders on the admin home page. Today's orders/sales/new
   customers are already in the stock dashboard bars, so they are
   not repeated.
6. **Save my settings.** Settings apply to your admin login only;
   other admins keep their own.

## Notes

- Nothing in core Zen Cart is modified. Turning the skin off restores
  the stock admin, except for the zenX Zen Books shortcut below.
  Uninstalling the plugin in Plugin Manager removes everything,
  including everyone's saved preferences (see Uninstall below).
- **zenX Zen Books shortcut:** if the zenX Zen Books plugin is installed, a pill
  labeled **zenX Zen Books** appears in the admin top header. It is only
  shown to signed-in admins whose profile may open the zenX Zen Books page
  (`check_page()`), and it stays visible even when the skin is switched
  off for that admin. If zenX Zen Books is not installed, no button appears.
- Saved color preferences survive upgrades, but uninstalling deletes
  them (below).
- The skin applies on the next page load after saving.

## Uninstall

Admin > Modules > Plugin Manager > zenX Admin > Uninstall removes
**everything** zenX Admin added: the Tools > zenX Admin page
registration and every profile grant for it, the preferences table
(**every admin's saved theme, colors and mode are deleted**), and the
generated login-background stylesheet in the plugin folder. The skin
and the zenX Zen Books header pill stop showing. Saved colors cannot be
recovered after uninstalling; reinstalling starts everyone from the
defaults. After uninstalling, remove the plugin folder
`zc_plugins/ZenxAdminSkin/` to finish. Installing and upgrading are
the only times the plugin creates/migrates its table; normal admin
page loads never run schema changes.

## Layout

Menu where you want it (left sidebar by default, right sidebar, top
bar, or bottom bar), modern topbar, new dashboard with cards and
choosable widget panels (the panels show independently of the
dashboard cards), and the zenX look on the remaining admin pages and
the login screen. The full layout description is in README.md.

## Categories / Products page
With the skin on, Catalog > Categories/Products gets the zenX look:
gradient header, square product thumbnails, green/red status pills,
pill action buttons, and search/filter controls in cards. Skin off
restores the stock page (the zenX Zen Books header shortcut aside, when
zenX Zen Books is installed).

## Product edit page
Catalog > Categories/Products > edit a product: fields sit in
section cards (Basics, Pricing, Inventory & IDs, Description,
Images, Shipping, More fields). Use the pill nav at the top to jump
to a section; the save bar sticks to the bottom. Price/cost fields
are highlighted, the product picture shows square. Saving works
the same as stock (Preview, then confirm).

## Light / dark
Light is the default for new admins. Dark mode (Tools > zenX Admin)
uses high-contrast text on panels, labels, legends, and filter bars.

- Redesign covers all remaining admin pages: Orders list/detail, Customers, Configuration, Modules, Reports, and generic tables/forms, in the same zenX style with dark-mode contrast. Plugin admin pages match too: zenX Zen Books, House Credit, Time Clock, Template Settings and Additional Images get the same cards/tables/buttons in light and dark (print pages like Printable Catalog and barcode label sheets stay white for printing).

Admin login: the sign-in and password-forgotten screens get the zenX look too - gradient background, rounded card with gradient strip, pill inputs, gradient button (default navy/accent, since nobody is signed in yet to load per-admin colors). Disabling the plugin restores the stock login.

Login screen background: Tools > zenX Admin - zenX Splash (big zenX watermark, default), Gradient, Plain light, or Dark. This one setting is global (nobody is signed in yet when the login screen shows); all other settings are per admin login.

No flash of stock admin: the skin (colors, light/dark, menu position, topbar style) is applied in the page head before first paint, the page stays covered behind a zenX background while it loads (even slow pages like Categories/Products), and it is revealed only once the sidebar layout is finished - page-to-page navigation goes straight to the zenX look.

Session timeout popup: the "Are you still there?" inactivity warning and the logged-out notice are restyled in the zenX look (gradient title, readable light/dark body, pill Continue Longer / Logout Now buttons) instead of the stock red/white alert.

## Upgrading from v1.0.2 or earlier (plugin renamed in v1.0.3)

Copy the `ZenxAdminSkin` folder into `zc_plugins/`, then install **zenX Admin** v1.0.15 from Admin > Plugins > Plugin Manager. Do not uninstall the old plugin first. The installer migrates the old registration, admin page and profile grants; configuration keys, settings and data are unchanged. Once v1.0.3 shows installed and enabled, delete the old plugin folder from `zc_plugins/`.
Payment handling panels (Authorize.Net refund/capture/void on the admin
order page) stay readable in dark mode (v1.0.12).

Dark mode covers card panels, light-background areas, muted text,
list groups and alerts on every admin/plugin page (v1.0.15); print
pages stay white. On Tools > zenX Admin, leaving with unsaved
changes asks before discarding them.
