# zenX Admin

A modern skin for the Zen Cart admin: color themes, your own colors,
light/dark mode, and dashboard cards - without touching core files.

Version 1.0.54, for Zen Cart 2.0.0 - 2.2.3.
Download: Zen Cart Plugins Library (zenX Admin, latest release). Support: a zenX Admin support thread will be opened on the Zen Cart forum once this release is approved, and its link will be added to the Library listing and the next release's notes - no support thread is linked yet.

## What it does

- **Color themes:** Navy, Teal, Burgundy, Forest, Charcoal, Purple, Slate -
  plus a **Custom** theme with primary + accent color pickers.
- **Per admin:** every admin login saves its own theme, colors, and mode.
- **Favorites menu:** pin the modules/pages you use most to a Favorites section at the top of the admin menu - star beside any menu link, or Tools > zenX Admin > Favorites tab. Per admin login.
- **Light / dark mode**, remembered per admin.
- **Menu position**: left sidebar, right sidebar, top bar, or bottom bar, per admin.
- **Header/topbar style**: Gradient (default), Solid, Glass, Minimal, or Dark, per admin.
- **Table / page heading style**: Theme (default, the theme gradient bar over
  tables and panels), Gradient, Solid, Glass, Minimal, or Dark, with its own
  heading color (theme color or your own), per admin - set separately from
  the header/topbar style in Tools > zenX Admin > Layout, with a live preview.
- **Dashboard cards** on the admin home: orders, sales and new customers
  today, orders and sales for 7 days, and the low-stock count, plus optional
  panels below the stock widgets.
- **Bigger buttons and touch targets**, cleaner tables, forms, and menus.
- **Non-destructive:** it is a CSS/JS overlay scoped to a body class.
  Turn the skin off and the stock admin is back - with one exception:
  if the zenX Zen Books plugin is also installed, its header shortcut pill
  (below) stays visible even with the skin off, for signed-in admins
  whose profile may open zenX Zen Books (`check_page()`). Uninstalling
  zenX Admin removes everything, including everyone's saved
  preferences (see Uninstall below).
- **zenX House Cleaning (data retention):** Tools > zenX House Cleaning
  (Superuser only) sets, per module, archive-after and purge-after days,
  purge on/off (default off) and export-before-purge, with defaults beside
  the fields, dry-run counts, a never-purge list (orders, payments, Zen
  Books, saved checks, house credit, refund returns, converted quotes)
  and an audit log. A cron-ready runner ships in `cron/`.
- **zenX Zen Books shortcut:** when the zenX Zen Books plugin is installed, a pill
  labeled **zenX Zen Books** sits in the admin top header for quick access.
  It only appears for signed-in admins whose profile is allowed to open
  the zenX Zen Books page (checked with `check_page()`), and it shows even if
  that admin has the skin switched off. Without zenX Zen Books installed,
  no button is added and nothing changes.

## Install

1. Unzip the package and copy its `zc_plugins/ZenxAdminSkin` folder
   into your store's `zc_plugins/` folder, so the plugin sits at
   `zc_plugins/ZenxAdminSkin/v1.0.54/` .
2. Admin > Modules > Plugin Manager > zenX Admin > Install.
3. Admin > Tools > zenX Admin - pick your theme/colors/mode, Save.

Install grants the settings page to the **Superuser** profile only,
because that page can also change the store-wide login background.
If every admin should set their own colors, a superuser can grant
their profiles access in Admin > Tools > Admin Profiles.

## Upgrade

Copy the new version folder into `zc_plugins/ZenxAdminSkin/` (for
example `zc_plugins/ZenxAdminSkin/v1.0.54/` alongside the old one), then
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

- the Tools > zenX Admin page registration, the hidden favorites
  endpoint registration, and every profile grant for them,
- the preferences table - **every admin's saved theme, colors, mode
  and favorites are deleted**, and
- the generated login-background stylesheet in the plugin folder, and
- the House Cleaning page registration and grants, its
  `ZENX_RETENTION_*` settings, and its audit/archive tables.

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

No flash of stock admin: the skin (colors, light/dark, menu position, topbar and heading styles) is applied in the page head before first paint, the page stays covered behind a zenX background while it loads (even slow pages like Categories/Products), and it is revealed only once the sidebar layout is finished - page-to-page navigation goes straight to the zenX look.

Session timeout popup: the "Are you still there?" inactivity warning and the logged-out notice are restyled in the zenX look (gradient title, readable light/dark body, pill Continue Longer / Logout Now buttons) instead of the stock red/white alert.

## Upgrading from v1.0.2 or earlier (plugin renamed in v1.0.3)

Copy the `ZenxAdminSkin` folder into `zc_plugins/`, then install **zenX Admin** v1.0.47 from Admin > Modules > Plugin Manager. Do not uninstall the old plugin first. The installer migrates the old registration, admin page and profile grants; configuration keys, settings and data are unchanged. Once zenX Admin shows installed and enabled, delete the old plugin folder from `zc_plugins/`.

## Product-edit Shipping section (v1.0.11)

On the product edit page, shipper fields (zenX Elite Shipper's Shipping dropdown, Always/Never Free Shipping and Units Per Pallet, plus legacy shipping-tag and individual-rate fields) are grouped into the **Shipping** section instead of **More fields**. Price, cost and MAP fields stay in Pricing.

## Cross-tab activity sync (v1.0.10)

Activity in any open admin tab — clicks, keys, touches, scrolling,
mouse movement, and the POS register heartbeat — resets the
inactivity timer in every other open admin tab, so an idle tab no
longer logs the whole session out while you work in another tab.
If every tab sits idle, the normal admin session timeout still
logs you out; the timeout length is unchanged. This runs for
every signed-in admin, whether or not the skin is enabled for
them. To see it working, add `?zenx_activity_test=1` to an admin
URL: a badge shows the last shared-activity time and updates when
you (or the POS heartbeat) are active in another tab.

## Payment handling panels (v1.0.12)

The Additional Payment Handling Options panels on the admin order page
(Authorize.Net refund/capture/void) are restyled in light and dark mode,
so their labels, inputs and buttons stay readable in dark mode.

## HTML editor dark mode (v1.0.13)

In dark mode the HTML editor (CKEditor 5 or TinyMCE) follows the dark
admin - toolbar, menu bar, dropdowns, dialogs, source view and the
editing surface - instead of staying a white island on pages like the
order Comments box and the product Description. Light mode keeps the
white editor. Editing-surface styling only; saved HTML is unchanged.

## Settings page tabs (v1.0.14)

Tools > zenX Admin is organised into Appearance / Layout / Dashboard tabs, one section page at a time, with collapsible sections, settings search, expand/collapse and a sticky save bar. Layout only - same fields, saved preferences unchanged.

## Global dark gaps + unsaved guard (v1.0.15)

Dark mode now covers card-style panels on any admin or plugin page
generically - `.card` and custom `*-card` panels, `.bg-light` /
`.bg-white` areas and the text inside them, muted/secondary text,
list groups and alerts (plain and coloured variants) - instead of
leaving white islands where a plugin's own stylesheet or inline
light background won. Screen only; printing stays light and
intentionally coloured surfaces keep their colour. On
Tools > zenX Admin, leaving the page with unsaved changes asks
first; saving clears the warning.

## Clickable dashboard tiles (v1.0.18)

Each dashboard card is a link to the page behind its number:
Orders today and Orders (7 days) open the orders list (newest
first), Sales today and Sales (7 days) open the zenX Sales
Report for the same period, New customers today opens the
customers list (newest first), and Low stock opens the
low-stock report. If a destination page is not installed, that
tile stays a plain card instead of a dead link.

## Icon buttons (v1.0.16)

Clean inline-SVG icons on the sidebar sections (icon chip + label;
collapse the sidebar and it becomes an icon rail with tooltips),
topbar links, common action buttons (Save, Cancel, Delete, Edit,
Add, Search, Preview, Print, Download, Refund, Hold and friends),
dashboard cards, panel headings and quick links, the product-edit
section nav, and settings/plugin tabs. Icons use the label's own
colour, so light mode, dark mode and every topbar theme stay
readable. Decoration only: labels, links and form actions are
unchanged, buttons that already have an icon are left alone, and
turning the skin off restores the stock admin.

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

A **Favorites** section sits at the top of the admin menu with the
modules/pages you use most. Click the star beside any menu link to
pin it there (click again to unpin), or manage the whole list -
add, remove, reorder - on Tools > zenX Admin > **Favorites** tab.
Favorites are saved per admin login, so every admin keeps their
own list; links come from the stock menu, so a page your profile
cannot open never appears. The star saves immediately; the
Favorites tab saves with the settings Save button.

## Editor Full Screen and resizing (v1.0.29)

Every rich-text/description editor - product, category, manufacturer, EZ page and other editor screens - carries a blue **Full Screen** button in a header strip on the editor itself, like CKEditor 4's maximize. Clicking it expands that editor alone (toolbar + text area) to fill the screen, scrolling inside the editor; click **Restore** or press **Esc** to return it. The page around the editor is not made fullscreen. Description editors start full width and tall with the label above and scroll inside (mouse wheel / touch); drag the grip in the bottom-right corner to resize width and height (size remembered in your browser).

## Attribute Stock shortcut (v1.0.30, label shortened v1.0.31)
On the product edit page, the right end of the section nav carries a **Attribute Stock** button. When the product has attributes it opens that product's variant-stock screen in zenX Attribute Stock in a new tab (unsaved edits stay put) and shows the variant-row count. With no attributes, an unsaved product, or Attribute Stock not installed, the button is disabled with a hint saying why.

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

The Discount Coupon title on the admin order page no longer opens the
catalog coupon-help popup (which died with "Illegal Access" for
admins); it opens that coupon in Coupon Admin in a new tab. On the
storefront account-history/order-status pages the same title links
to the generic Discount Coupon page unless the checkout session
coupon matches. Long order-total titles wrap instead of overflowing,
discount amounts show their minus sign. (v1.0.36 briefly showed the
configured store logo in the admin header; v1.0.37 restored
store-name text - see below.)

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

House Cleaning Review records: each module row has a Review records button showing the exact records that would archive or purge (separate tabs), searchable and paginated, with CSV export. Uncheck a record to exclude/keep it. Purge only deletes records confirmed with Confirm reviewed (require-review setting, default on; confirmation valid days setting, default 30). Run now shows counts and asks for confirmation first.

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
