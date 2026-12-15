# zenX Admin - Instructions

## Install

1. Copy `JnsAdminSkin` into `zc_plugins/` (keep the `v1.0.0` folder inside).
2. Admin > Modules > Plugin Manager > zenX Admin > Install. This creates
   the `<prefix>jns_admin_skin_prefs` table if needed and registers
   Tools > zenX Admin for every admin profile.
3. Admin > Tools > zenX Admin - pick your theme/colors/mode, Save.

## Upgrade

Copy the new folder over `zc_plugins/JnsAdminSkin/`, then Plugin Manager >
zenX Admin > Upgrade when prompted. The schema step is idempotent (adds
missing columns only) and preserves saved preferences. No external
service is contacted; the optional Zen Books / House Credit dashboard
widgets only read those plugins' tables when they exist.

## Pick your colors

1. Admin > **Tools > zenX Admin**.
2. **Skin on** - uncheck to go back to the stock admin look. (One
   exception: if the Zen Books plugin is installed, its **Zen Books**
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
  the stock admin, except for the Zen Books shortcut below.
  Uninstalling the plugin in Plugin Manager removes the skin and the
  shortcut pill, but keeps everyone's saved preferences (see
  Uninstall below) - it does not remove everything unless you purge it.
- **Zen Books shortcut:** if the Zen Books plugin is installed, a pill
  labeled **Zen Books** appears in the admin top header. It is only
  shown to signed-in admins whose profile may open the Zen Books page
  (`check_page()`), and it stays visible even when the skin is switched
  off for that admin. If Zen Books is not installed, no button appears.
- Saved color preferences are kept if you uninstall and reinstall,
  unless you purge them (below).
- The skin applies on the next page load after saving.

## Uninstall

Admin > Modules > Plugin Manager > zenX Admin > Uninstall is
**non-destructive**: it only deregisters the Tools > zenX Admin page.
The skin and the Zen Books header pill stop showing, but the
preferences table (every admin's saved theme/colors/mode) and the
generated login-background stylesheet are kept on purpose, so
reinstalling later restores everyone's settings. Installing and
upgrading are the only times the plugin creates/migrates that table;
normal admin page loads never run schema changes.

To remove zenX Admin completely (purge), after uninstalling:

1. Drop the preferences table. Replace `<prefix>` with your store's
   database table prefix (`DB_PREFIX` in
   `includes/configure.php` - often `zen_`, sometimes empty):

   ```sql
   DROP TABLE IF EXISTS <prefix>jns_admin_skin_prefs;
   ```

2. Delete the generated login-background stylesheet(s):
   `zc_plugins/JnsAdminSkin/v1.0.0/admin/includes/css/global_stylesheet_zenx_login_*.css`
3. Remove the plugin folder: `zc_plugins/JnsAdminSkin/`

## Layout
Completely different from stock: menu where you want it - left sidebar (default), right sidebar, top bar, or bottom bar, per admin in Tools > zenX Admin (the stock menu, moved - same links and permissions, sections that fly out to the right on hover like a mega menu - the sidebar list never moves, long sections go two columns and scroll inside the panel (click still works on touch, inline accordion on mobile), collapse button, off-canvas on mobile), modern topbar with pill search boxes and a per-admin header style (Gradient default, Solid, Glass, Minimal, or Dark - Tools > zenX Admin) (responsive: brand ellipsizes, Home/Storefront go icons-only, then timezone/date drop at narrow widths so the searches never clip under the date), new dashboard (today + 7-day cards, low stock, recent orders; stock KPI bars hidden, chart/status zones restyled). Color presets/custom colors and light/dark still apply. Skin off = stock admin, apart from the Zen Books header shortcut when Zen Books is installed (see Notes above).

Dashboard: zenX cards on top (stock colored KPI bars hidden - they duplicate the cards); sales chart, Orders by Status, recent-orders table and bottom widgets are kept and restyled as zenX panels in your theme colors. Tools > zenX Admin has a toggle to hide those panels for a clean cards-only dashboard (recent orders list then shows under the cards, so nothing is lost or duplicated).
Top Sellers widget rows are compact: 48px square-cropped thumbnails and rounded sold quantities.

Dashboard widgets: Tools > zenX Admin - choose which extra panels fill the blank middle of the dashboard (sales tax to set aside, house credit balances, low stock list, recent customers, quick links), and their style: Cards, List, or Compact. Per-admin; house credit / Zen Books tax transfers only show when those plugins are installed.

## Categories / Products page
With the skin on, Catalog > Categories/Products gets the zenX look:
gradient header, square product thumbnails, green/red status pills,
pill action buttons, and search/filter controls in cards. Skin off
restores the stock page (the Zen Books header shortcut aside, when
Zen Books is installed).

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

- Redesign covers all remaining admin pages: Orders list/detail, Customers, Configuration, Modules, Reports, and generic tables/forms, in the same zenX style with dark-mode contrast. Plugin admin pages match too: Zen Books, House Credit, Time Clock, Template Settings and Additional Images get the same cards/tables/buttons in light and dark (print pages like Printable Catalog and barcode label sheets stay white for printing).

Admin login: the sign-in and password-forgotten screens get the zenX look too - gradient background, rounded card with gradient strip, pill inputs, gradient button (default navy/accent, since nobody is signed in yet to load per-admin colors). Disabling the plugin restores the stock login.

Login screen background: Tools > zenX Admin - zenX Splash (big zenX watermark, default), Gradient, Plain light, or Dark. This one setting is global (nobody is signed in yet when the login screen shows); all other settings are per admin login.

No flash of stock admin: the skin (colors, light/dark, menu position, topbar style) is applied in the page head before first paint, the page stays covered behind a zenX background while it loads (even slow pages like Categories/Products), and it is revealed only once the sidebar layout is finished - page-to-page navigation goes straight to the zenX look.

Session timeout popup: the "Are you still there?" inactivity warning and the logged-out notice are restyled in the zenX look (gradient title, readable light/dark body, pill Continue Longer / Logout Now buttons) instead of the stock red/white alert.
