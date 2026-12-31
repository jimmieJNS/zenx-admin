# zenX Admin - Instructions

## Install

1. Unzip the package and copy its `zc_plugins/ZenxAdminSkin` folder
   into your store's `zc_plugins/` folder, so the plugin sits at
   `zc_plugins/ZenxAdminSkin/v1.0.54/` .
2. Admin > Modules > Plugin Manager > zenX Admin > Install. This creates
   the `<prefix>zenx_admin_skin_prefs` table if needed and registers
   Tools > zenX Admin for the Superuser profile only (that page can
   change the store-wide login background). Grant other profiles in
   Admin > Tools > Admin Profiles if every admin should set their
   own colors.
3. Admin > Tools > zenX Admin - pick your theme/colors/mode on the Appearance tab (Layout, Dashboard and Favorites tabs hold the rest), Save.

Download: Zen Cart Plugins Library (zenX Admin, latest release). Support: a zenX Admin support thread will be opened on the Zen Cart forum once this release is approved, and its link will be added to the Library listing and the next release's notes - no support thread is linked yet.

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
registration, the hidden favorites endpoint and every profile grant
for them, the preferences table (**every admin's saved theme, colors,
mode and favorites are deleted**), and the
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

No flash of stock admin: the skin (colors, light/dark, menu position, topbar and heading styles) is applied in the page head before first paint, the page stays covered behind a zenX background while it loads (even slow pages like Categories/Products), and it is revealed only once the sidebar layout is finished - page-to-page navigation goes straight to the zenX look.

Session timeout popup: the "Are you still there?" inactivity warning and the logged-out notice are restyled in the zenX look (gradient title, readable light/dark body, pill Continue Longer / Logout Now buttons) instead of the stock red/white alert.

## Upgrading from v1.0.2 or earlier (plugin renamed in v1.0.3)

Copy the `ZenxAdminSkin` folder into `zc_plugins/`, then install **zenX Admin** v1.0.47 from Admin > Modules > Plugin Manager. Do not uninstall the old plugin first. The installer migrates the old registration, admin page and profile grants; configuration keys, settings and data are unchanged. Once zenX Admin shows installed and enabled, delete the old plugin folder from `zc_plugins/`.
Payment handling panels (Authorize.Net refund/capture/void on the admin
order page) stay readable in dark mode (v1.0.12).

Dark mode covers card panels, light-background areas, muted text,
list groups and alerts on every admin/plugin page (v1.0.15); print
pages stay white. On Tools > zenX Admin, leaving with unsaved
changes asks before discarding them.

Icon buttons (v1.0.17): sidebar sections, topbar links, common
action buttons, dashboard cards/quick links, product section nav
and tabs get clean icons that follow the label colour in light
and dark mode. The collapsed sidebar is an icon rail with
tooltips. Labels and actions are unchanged.

## v1.0.18 (2026-12-23)

Manifest widened to Zen Cart 2.0.0-2.2.3; admin skin uses only the observer/global CSS-JS loaders present since 2.0.0 (cmd= admin routing also exists in 2.0.0), no core admin template overrides to port.

## Favorites menu (v1.0.19, skin-change fix v1.0.20)

Favorites are per admin login and survive changing the theme, mode, menu position, or turning the skin off (with the skin off they show on the stock menu). Saving skin settings never clears them; only unpinning or unticking in the Favorites tab does.

> **Favorites saved before v1.0.41:** favorite links must now be a plain
> admin `.php` link (for example `index.php?cmd=orders`). A favorite saved
> by an older version whose link is not of that form - for example one
> containing a `/` after the `?`, a scheme such as `http:`, or an absolute
> path - is dropped: it no longer shows in the Favorites menu and is
> removed the next time favorites are saved. Pin the page again from the
> menu star to bring it back.

The **Favorites** section at the top of the admin menu holds the
modules/pages you use most. Click the star beside any menu link
to pin or unpin it (saves right away), or open Tools > zenX Admin
> **Favorites** tab to tick links, remove them, and reorder with
the arrows, then Save. Favorites are per admin login - your list
is yours, other admins keep their own.

## Editor Full Screen and resizing (v1.0.29)

Every rich-text/description editor - product, category, manufacturer, EZ page and other editor screens - carries a blue **Full Screen** button in a header strip on the editor itself, like CKEditor 4's maximize. Clicking it expands that editor alone (toolbar + text area) to fill the screen, scrolling inside the editor; click **Restore** or press **Esc** to return it. The page around the editor is not made fullscreen. Description editors start full width and tall with the label above and scroll inside (mouse wheel / touch); drag the grip in the bottom-right corner to resize width and height (size remembered in your browser).

## Attribute Stock shortcut (v1.0.30, label shortened v1.0.31)
Product edit page, right end of the section nav: **Attribute Stock** opens that product in zenX Attribute Stock (new tab) when it has attributes; otherwise disabled with a hint.

## Listing bottom buttons (v1.0.35)

Edit Category, Back, New Category, New Product and the product-type select at the bottom of Catalog > Categories/Products lay out in a wrapping row sized to their labels, so Edit Category no longer overlaps Back.

## Storefront link on the product listing (v1.0.34)

Every product row in Catalog > Categories/Products has an external-link button at the end of its action icons. It opens that product's live storefront page in a new tab, so the listing and its search/filter stay put.

## Product-listing action-icon state (v1.0.32, color setting v1.0.34)

On Catalog > Categories/Products, the action buttons at the right of
each product row show whether the thing behind them is active:
**filled = active, muted dashed outline = not active**, with
the detail in the tooltip. The filled color stays with the theme by
default - the theme accent (theme blue #2f80ed on the Navy theme,
the same blue as the admin primary buttons). The shop can choose
its own color in **Tools > zenX Admin > Appearance > Theme & colors
> Listing active-icon color**: preset swatches or any color from the
picker, with a live preview. That setting is shop-wide (stored in
the configuration table as `ZENX_ADMIN_LISTING_ICON_COLOR`; empty =
follow the theme accent), so every admin sees the same color, and
the letter on the filled icon turns black or white automatically
so it stays readable on any color, light or dark mode.

- **A** filled when the product has attributes - tooltip shows the
  count (Please Choose/Select placeholders do not count) and
  clicking it opens zenX Attribute Stock for that product in a new
  tab. The standalone layers icon Attribute Stock used to put in
  the status/quantity area is removed, so there is one entry per
  row; A replaces its stock attributes-controller link in that
  case. With no attributes A is muted and keeps the stock link to
  add attributes.
- **$** filled when a sale price is active and/or quantity discounts
  exist - the tooltip says which, with the sale price; muted when
  neither.
- **\*** filled when meta tags (keywords/description) are set.
- **Single-image button** (Image Handler) filled when the product
  has a main image, muted when it has none.
- **Stacked-images button** (Additional Images - a distinct glyph,
  it used to match the main-image button) filled when the product
  has additional images, with the count in the tooltip.

Edit, delete, move (M) and copy (C) have no on/off state and stay
normal. The category-row meta-tags button gets the same filled/muted
treatment.

## Order coupon link and totals (v1.0.36, header text v1.0.37)

No settings. The admin order-page Discount Coupon title opens the
coupon in Coupon Admin (new tab) instead of the catalog popup that
showed "Illegal Access". Long total titles wrap, discount amounts
show a minus sign. (The header logo swap in v1.0.36 was removed
in v1.0.37 - the header brand is store-name text.)

## v1.0.37

Admin header brand is store-name text again (logo swap removed). Order coupon link, totals wrapping and discount minus sign fixes remain.

## v1.0.38

Version/install-path corrections in README and INSTRUCTIONS, and
the manifest now lists all nine claimed Zen Cart releases (2.0.0,
2.0.1, 2.0.2, 2.1.0, 2.1.1, 2.2.0, 2.2.1, 2.2.2, 2.2.3) with
`minZcVersion` 2.0.0. Inline JSON on admin pages is hex-escaped so
a favorites label containing markup stays inert text. Favorites
tab saving and the product-listing icon state / storefront link
now work on a stock store (they previously relied on behaviour
stock Zen Cart does not provide). No settings or data changes.

## v1.0.39

The Favorites count badge now sits on the star icon's top-right
corner instead of as a pill after the label. Collapsed, the label
is hidden and the pill floated beside the icon rail; on the icon
it stays aligned expanded, collapsed, and in every menu position.
Skin off keeps the inline pill on the stock menu. No settings or
data changes.

## v1.0.41

- **Dashboard follows profile permissions:** orders, sales, sales-tax,
  recent-customer and House Credit cards/panels - and every Quick
  link - are shown only to a superuser or an admin whose profile may
  open the matching page (`zen_is_superuser()` / `check_page()`), and
  the underlying queries are skipped when the answer is no.
- **Product edit without POSM:** the variant count checks that the
  POSM `products_options_stock` table exists before querying it, so
  editing a product no longer stops with a database error on stores
  without POSM installed.
- **Login background survives upgrade:** install and upgrade rewrite
  the saved login-background stylesheet into the new version folder
  (including a move from the old JnsAdminSkin plugin). If the plugin
  css folder is not writable, saving settings now warns instead of
  silently keeping the old background.
- **Favorites cannot be erased by a long menu name:** labels/sections
  are truncated on character boundaries (accented and non-Latin
  names included), a list that cannot be encoded is never saved over
  the stored one, favorite links must be a plain admin `.php` link
  (any scheme is refused) and are length-capped.
- **Currency symbol:** euro/pound (stored as `&euro;` / `&pound;`) now
  show as the real symbol on the dashboard instead of the literal
  entity text.
- **Favorites and new admin profiles:** install/upgrade grants the
  hidden favorites endpoint to every profile that exists at that
  time. If you create a new admin profile later, grant it the
  favorites page in Admin > Tools > Admin Profiles so its admins can
  pin favorites (any later zenX Admin upgrade also re-grants it to
  every profile then existing).

## v1.0.47 (2026-12-29)

- With the menu at the bottom, Save and Cancel buttons that Zen Cart pins to the foot of the window now sit above the menu bar, as do the save bars on the product and settings pages.
- With the menu at the top, long menus end inside the window and scroll to their last link; the tabs on the product and settings pages stay below the bar.
- With the bar at the top or bottom, a slow mouse move to an open list no longer opens another menu on the way.
- New "Repair settings table" button, shown when the table or a column is missing.
- Easier-to-read text in several places, lighter black icons in dark mode, black text when printing.
- The live preview now updates the header bar, links and sample bar.

## v1.0.46

with the menu at the top or bottom, the menu now wraps to a second row so every group can be reached; headings, labels and notes on Products to Categories, Option Values Manager and the Modules side panel can be read; very light custom primary colors are darkened just enough to stay readable; submenu links under the mouse are easier to read; a failed settings save changes nothing; no empty strip above a top menu. No database changes.

## v1.0.45

on Zen Cart 2.x the dashboard cards and panels now appear and the header/topbar styles now apply to the stock header bar; heading, header and link colors are adjusted to stay readable with every style and color; side panel headings, heading rows outside a table head and the Orders list headings fixed; dark mode TinyMCE buttons and admin link buttons readable; a failed settings save now says so.

No database changes.

## v1.0.44

fixed a script error in the browser console when going to a page without the skin (skin off, plugin disabled or uninstalled, sign-out). Note: a favorite saved before v1.0.39 whose link contains characters no longer allowed is dropped from the list; pin that page again.

## v1.0.43

page changes are now one step - the previous page stays on screen until the next is completely built (no more "zenX" loading screen between pages), in browsers that support it; older browsers get a plain background for that moment. Fixed: on released Zen Cart 2.x the menu stayed in its stock place above the page because the sidebar only recognised the newer menu markup; both are recognised now.

## v1.0.42

- **Sales cards and tax panel follow the stock sales report:** they now
  check Zen Cart's own sales report page
  (`FILENAME_STATS_SALES_REPORT_GRAPHS`). v1.0.41 checked a page name
  stock Zen Cart does not define, so a non-superuser whose profile held
  the sales report never saw "Sales today", "Sales (7 days)" or the
  sales-tax panel. The old name is still accepted beside it for add-ons
  that define it, and without zenX Sales Report / zenX Zen Books the
  sales tiles and tax panel now link to the stock sales report.
- **Categories / Products quick link fixed:** it now opens the
  category/product list (`FILENAME_CATEGORY_PRODUCT_LISTING`, Catalog >
  Categories/Products) instead of the single-category edit page, which
  rendered empty, and it is shown to profiles that may open the list.
- **Low stock** card/panel also accept the Categories/Products listing
  page, not only the low-stock report.
- **Older favorites:** a favorite saved before v1.0.41 whose link is not
  a plain admin `.php` link (for example a `/` after the `?`) is dropped
  - see the note under Favorites menu above. Pin the page again from the
  menu to restore it.
- **Support thread:** none is linked yet; one will be opened on the Zen
  Cart forum after this release is approved and linked from the Library
  listing and the next release's notes.
- Full changelog moved from `manifest.php` to `CHANGELOG.md`.
  Adds the heading style and heading color settings (two new columns in the settings table).


## v1.0.48 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
## v1.0.50 (2026-12-30)

- Top header stays on one row at desktop widths: the admin search box shrinks to fit and Help / Map sits inline, so alert banners below the header are never covered. Narrow widths wrap cleanly, with page padding matched to the real header height.

## v1.0.49 (2026-12-30)

Admin search box in the top header (Ctrl+K) finds modules, pages, tabs and settings by plain words; results only list pages the signed-in admin may open. New Tools > zenX Admin Help / Map page lists everything your login may open, grouped by menu, filterable and printable. Settings in Tools > zenX Admin > Search & Map: search on/off, Help/Map on/off, placeholder text, max results, extra keywords (defaults shown beside each field).

## v1.0.51 (2026-12-30)

- Help / Map is now a floating bubble on every admin page (bottom-right above the order alerts by default, or bottom-left), draggable to anywhere, with an x to hide it for the session. Bubble on/off and position are settings in Tools > zenX Admin > Search & Map. The header Help / Map pill is gone, and the admin search box keeps a usable width so its placeholder stays readable on one header row.

## v1.0.52 (2026-12-30)

- New Tools > zenX House Cleaning page (data retention, Superuser only, findable in admin search by retention/archive/purge/cleanup/old quotes): per module - Quotes, Returns, Fraud Guard, Cart Abandonment history, Expiry batches, Sample Orders, Check drafts, Logs, db_cache - archive after days, purge after days, purge on/off (default OFF), export before purge on/off (default ON), defaults beside every field, and a read-only dry-run count of what would archive/purge today. Conservative defaults: quotes archive 365 / purge 1095 (drafts never sent purge after 365), cleared fraud 365/1095, expiry purge 365 after expiry, sample orders 365/1095, cart history kept 14 days, logs 30 days, db_cache 7 days. Never purged, shown plainly on the page: orders, order payments/refunds, Zen Books bills/payments/payroll, saved checks, house credit ledger, returns tied to a refund, converted quotes, fraud blocklist. Settings are ZENX_RETENTION_* configuration keys. Every save/run/archive/purge/skip writes an audit row shown on the page. Cron-ready runner at cron/zenx_house_cleaning_cron.php (dry-run by default; --run archives/purges only when the master switch and each module's purge switch are on, exports first where set, at most 500 records per module per run). Installing/upgrading deletes nothing and leaves every purge switch off.

Review before deleting: Tools > zenX House Cleaning > Review records on a module row. Check the Would purge tab, export CSV if wanted, uncheck anything to keep, then Confirm reviewed purge records. Only confirmed records can purge.

## House Cleaning providers (for other module authors)

House Cleaning works with only the modules a store has installed.
A module that is absent, disabled, or whose table is missing
columns House Cleaning needs is shown as not installed, its row is
disabled, and it is never queried - no errors. That applies to the
built-in rows and to registered providers alike.

To plug your own module in, add ONE file to your plugin:

`zc_plugins/<YourPlugin>/<version>/admin/includes/extra_datafiles/zenx_house_cleaning_provider.php`

It is only read while your plugin is enabled in Plugin Manager
(and it also works from the House Cleaning cron runner). Return:

```php
<?php
return [
    'key' => 'WIDGETS',              // A-Z 0-9 _, max 24 chars; settings become ZENX_RETENTION_WIDGETS_*
    'label' => 'Widgets',
    'table' => 'zenx_widgets',       // without DB prefix
    'id' => 'widget_id',
    'archive' => 365,                // default archive-after days
    'purge' => 1095,                 // default purge-after days (purge switch still defaults OFF)
    'note' => 'Finished widgets only. Widgets tied to an order are never purged.',
    'statuses' => ['completed', 'cancelled'],   // eligible statuses
    'status_column' => 'status',
    'date_columns' => ['completed_date', 'date_added'], // COALESCE, age counts from here
    'never_purge_where' => 'orders_id > 0',     // SQL fragment; matching rows never purge
    'extra_where' => '',                          // optional extra eligibility SQL
    'columns' => ['orders_id'],                   // every column your fragments/review use
    'children' => [['zenx_widget_items', 'widget_id']], // deleted with the parent on purge
    'review' => [                                 // Review records list fields (column or SQL expression)
        'reference' => 'widget_number',
        'date' => 'COALESCE(completed_date, date_added)',
        'status' => 'status',
        'customer' => "CONCAT_WS(' ', customer_name, customer_email)",
        'amount' => 'total',
        'detail' => 'memo',
    ],
];
```

That is all: your module gets a House Cleaning row with archive /
purge days, purge switch (default off), export-before-purge,
dry-run counts, Review records with exclude/confirm, audit entries
and the cron runner - no House Cleaning code edits. Declare every
column your SQL fragments touch in `columns` (plain review columns
and date/status columns are added automatically); if any is missing
on a store, your row is skipped instead of erroring. For criteria
the declarative fields cannot express, return a
`'where' => function (string $kind, int $days): string { ... }`
callable returning the eligibility WHERE instead. An observer on
`NOTIFY_ZENX_HOUSE_CLEANING_PROVIDERS` adding the same array to
`$providers` also works in admin requests, but the file is
preferred because cron reads it too.
