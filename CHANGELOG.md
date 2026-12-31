# zenX Admin - Changelog

## v1.0.55 (2026-12-30)

First release after 1.0.47; builds 1.0.48 - 1.0.54 were not published.

- Admin search box in the header (Ctrl+K) and a Tools > zenX Admin Help / Map page, both limited to pages your login may open. Each can be turned off in Tools > zenX Admin > Search & Map.
- Help / Map is linked in the header. The floating button is optional and off by default.
- Header stays on one row at desktop widths.
- Popovers and tooltips are readable in dark mode.
- Opening a plugin PHP file by its web address shows "Illegal Access".
- Fixed: a menu list opened in a wide window kept that height after the window was made narrow, hiding its last links.
- Fixed: with the menu at the bottom or top, a slow mouse move to an open list could open Favorites instead.
- Fixed: in narrow windows the round menu button and Help / Map button could cover save buttons; they now move up.
- Fixed: when the database refuses a settings table repair, the plugin's own message is shown.
- Fixed: uninstall now also removes the Help / Map button settings.

## v1.0.47 (2026-12-29)

- With the menu at the bottom, Save and Cancel buttons that Zen Cart pins to the foot of the window now sit above the menu bar, as do the save bars on the product and settings pages.
- With the menu at the top, long menus end inside the window and scroll to their last link; the tabs on the product and settings pages stay below the bar.
- With the bar at the top or bottom, a slow mouse move to an open list no longer opens another menu on the way.
- New "Repair settings table" button, shown when the table or a column is missing.
- Easier-to-read text in several places, lighter black icons in dark mode, black text when printing.
- The live preview now updates the header bar, links and sample bar.

## v1.0.46 (2026-12-29)

with the menu at the top or bottom, the menu now wraps to a second row so every group can be reached; headings, labels and notes on Products to Categories, Option Values Manager and the Modules side panel can be read; very light custom primary colors are darkened just enough to stay readable; submenu links under the mouse are easier to read; a failed settings save changes nothing; no empty strip above a top menu. No database changes.

## v1.0.45 (2026-12-28)

on Zen Cart 2.x the dashboard cards and panels now appear and the header/topbar styles now apply to the stock header bar; heading, header and link colors are adjusted to stay readable with every style and color; side panel headings, heading rows outside a table head and the Orders list headings fixed; dark mode TinyMCE buttons and admin link buttons readable; a failed settings save now says so.

## v1.0.44 (2026-12-28)

fixed a script error in the browser console when going to a page without the skin (skin off, plugin disabled or uninstalled, sign-out). Note: a favorite saved before v1.0.39 whose link contains characters no longer allowed is dropped from the list; pin that page again.

## v1.0.43 (2026-12-28)

page changes are now one step - the previous page stays on screen until the next is completely built (no more "zenX" loading screen between pages), in browsers that support it; older browsers get a plain background for that moment. Fixed: on released Zen Cart 2.x the menu stayed in its stock place above the page because the sidebar only recognised the newer menu markup; both are recognised now.

## v1.0.42 (2026-12-27)

dashboard permission/link page names corrected - sales cards and the sales-tax panel now check Zen Cart's own sales report page FILENAME_STATS_SALES_REPORT_GRAPHS (v1.0.41 checked FILENAME_STATS_SALES_REPORT, which stock Zen Cart does not define, so a non-superuser whose profile held the sales report never saw them; the old name is kept beside it for add-ons that define it, and the sales tiles/tax panel now link to the stock sales report when zenX Sales Report / zenX Zen Books are not installed); the Categories / Products quick link now opens FILENAME_CATEGORY_PRODUCT_LISTING, the category/product list (it opened FILENAME_CATEGORIES, the single-category edit page, which renders empty with no action), and its permission follows the listing page; the low-stock card/panel also accept the Categories/Products listing page. README/INSTRUCTIONS: support-thread wording corrected (a thread will be opened after this release is approved and linked from the Library listing - none is linked yet) and a note added that a favorite saved before v1.0.41 whose link is not a plain admin .php link is dropped. Full changelog moved to CHANGELOG.md in this folder. Header/topbar style now restyles the whole header - the sidebar/menu bar takes the same Gradient/Solid/Glass/Minimal/Dark style as the top bar in light and dark mode (it stayed the primary gradient whatever was picked, so the change looked half-applied), Glass/Minimal light-mode sidebar text, icon chips, mobile submenu and hamburger toggle are dark-on-light, and the settings page previews topbar style, mode, theme/custom colors and menu position live on the real header before saving; stylesheet renamed global_stylesheet_zenx_admin_20261227a.css for cache busting. Table / page heading style is now its own per-admin setting (Tools > zenX Admin > Layout): Theme (default, the original primary-to-accent gradient), Gradient, Solid, Glass, Minimal or Dark, with a separate heading colour (theme colour or a picked colour, preset dots included) and a live preview strip; it restyles table heading bars, panel/info-box headings, modal headers and page-heading text in light and dark mode, independent of the header/topbar style. Two preference columns (heading_style, heading_color) are added by the installer on install/upgrade; existing preferences keep the Theme default. Stylesheet renamed global_stylesheet_zenx_admin_20261227b.css for cache busting.

## v1.0.41 (2026-12-27)

dashboard data now follows admin profile permissions - orders/sales/tax/recent-customers/House Credit cards and panels (and every quick link) are shown, and queried, only for a superuser or a profile that may open the matching page (zen_is_superuser/check_page); product edit no longer fatals on stores without the POSM products_options_stock table (existence checked first); install and upgrade rewrite the saved login-background stylesheet into the new version folder, so upgrading (or moving from JnsAdminSkin) keeps Gradient/Plain/Dark instead of reverting to Splash, and a stylesheet that cannot be written now warns on the settings page and logs instead of failing silently behind @; favorites labels/sections are truncated on character boundaries (mb_substr, invalid UTF-8 scrubbed) and a list that cannot be JSON-encoded is never saved over the stored list, so a long accented/non-Latin menu name cannot erase favorites; favorite links must be a plain admin .php link (any scheme refused) and are length-capped; euro/pound currency symbols are decoded instead of double-escaping to &euro;/&pound; on the dashboard; the favorites endpoint is granted to every existing profile from the profiles table on install/upgrade (a profile created later needs it granted in Admin Profiles - see README); README/INSTRUCTIONS stale version and Plugin Manager path corrected.

## v1.0.40 (2026-12-26)

product-listing Additional Images button restored - listing script recognizes the distinct btn-additional-images class (Additional Images v1.0.4 stacked glyph) and, when that plugin is installed but its button is absent from a row, injects the stacked-images button linking to the gallery manager for that product, decorated with its additional-image count/state like the other action icons; no plugin installed = no invented link.

## v1.0.39 (2026-12-26)

favorites count badge moved onto the star icon's top-right corner - collapsed, the label is hidden and the old pill after the label floated beside the icon rail, clipped and unaligned; the count now rides inside the icon chip in every menu position (left/right/top/bottom, mobile), skin-off keeps the inline pill on the stock menu; stylesheet renamed global_stylesheet_zenx_admin_20261226d.css for cache busting.

## v1.0.38 (2026-12-26)

fixes from the vanilla rig walk - README/INSTRUCTIONS version and install path corrected to v1.0.38, manifest zcVersions completed to all nine claimed releases (v200-v223 including v202, v211, v220) and minZcVersion 2.0.0 added; inline JSON in admin pages is now hex-escaped (JSON_HEX_TAG/AMP/APOS/QUOT) so a favorites label or dashboard name containing markup can never break out of its script block; favorites tab save fixed on stock stores (the admin strict sanitizer encodes the JSON quotes, which silently wiped the list - the JSON is now decoded before parsing, labels keep their real & and quotes); product-listing action-icon state and storefront link fixed on stock stores (they listened for an event stock Zen Cart only fires for category rows, absent in 2.0.x - product rows are now collected from the stock ADD_ICON event). No settings or data changes.

## v1.0.37 (2026-12-25)

admin header brand restored to store-name text (v1.0.36 logo swap removed at shop request); coupon link, totals wrap and discount minus fixes kept.

## v1.0.36 (2026-12-25)

order coupon link fixed - stock links the Discount Coupon title on the admin order page to the catalog popup_coupon_help page, whose guard needs a catalog session coupon id an admin never has, so it died with Illegal Access (and destroyed the catalog cart/session); admin now opens that coupon in Coupon Admin in a new tab, and on the catalog side (account history / order status, same dead popup) the title links to the generic Discount Coupon page unless the checkout session coupon matches, when the stock popup stays. Order page polish: long order-total titles (freight method strings) wrap instead of overflowing the totals table, discount amounts (coupon/gift voucher/group pricing) show their minus sign instead of reading as a charge (stock keeps the minus only as an &#8209; entity in the totals text), any literal &#8209; in page text renders as a real minus, and the admin header brand shows the configured store logo instead of truncated store-name text when a logo file exists; stylesheet renamed global_stylesheet_zenx_admin_20261225c.css for cache busting.

## v1.0.35 (2026-12-25)

product-listing bottom buttons no longer overlap - stock puts Edit Category in a one-column grid cell narrower than its label, so the button spilled over Back beside it; the whole bottom-right action group (Edit Category, Back, New Category, New Product and the product-type select) is now a wrapping flex row where each control sizes to its content with a gap, in light and dark mode and at narrow widths; stylesheet renamed global_stylesheet_zenx_admin_20261225b.css for cache busting.

## v1.0.34 (2026-12-25)

storefront link on the product listing - every product row in Catalog > Categories/Products gets an external-link button at the end of its action icons that opens that product's live storefront page in a new tab (the listing and its search/filter stay put). The URL is built the stock admin way for the product's own info page (zen_catalog_href_link with its product-type handler), so a URI-mapping plugin that intercepts catalog links can pretty it and otherwise the plain product URL redirects to the pretty one; stylesheet renamed global_stylesheet_zenx_admin_20261225a.css for cache busting.

## v1.0.33 (2026-12-24)

listing active-icon colour stays with the theme and is now a shop setting - filled action icons (A / $ / * / image) were hard-coded green; they now use the theme accent by default (navy theme blue #2f80ed, the admin primary-button blue) and Tools > zenX Admin > Appearance > Theme & colors > Listing active-icon color lets the shop pick a preset or any colour, with a live preview. The choice is shop-wide in the configuration table (ZENX_ADMIN_LISTING_ICON_COLOR, empty = follow the theme accent, added by the installer, removed on uninstall) and is emitted as --zenx-listing-icon with --zenx-listing-icon-text auto-picked black/white for contrast, so any colour stays readable in light and dark mode; muted dashed inactive icons, tooltips and state logic unchanged; stylesheet renamed global_stylesheet_zenx_admin_20261224m.css for cache busting.

## v1.0.32 (2026-12-24)

product-listing action icons show their state at a glance - filled green when active, muted dashed outline when not: A = attributes (count in the tooltip, Please Choose/Select placeholders not counted), $ = sale price active and/or quantity discounts (tooltip says which, with the sale price), * = meta tags set, single-image button = main image (Image Handler), stacked-images button = additional images (count in the tooltip; the glyph is now distinct from the main-image button it used to match). A also takes over the zenX Attribute Stock link - the standalone layers icon in the status/quantity area is removed and A opens Attribute Stock for that product in a new tab when attributes exist (replacing its stock attributes-controller link), keeping the stock link when there are none, so there is one Attribute Stock entry per row. Edit/delete/move/copy have no on/off state and stay normal; category-row meta-tags button gets the same filled/muted treatment. State looked up in bulk for the rows on screen; stylesheet renamed global_stylesheet_zenx_admin_20261224l.css for cache busting.

## v1.0.31 (2026-12-24)

product-edit shortcut button relabelled Attribute Stock (variant count kept, POSM wording removed from label and hints); stylesheet renamed global_stylesheet_zenx_admin_20261224k.css for cache busting.

## v1.0.30 (2026-12-24)

POSM / Attribute Stock button on the product edit page - right end of the section nav, opens that product in zenX Attribute Stock (tab=product) in a new tab so unsaved edits are not lost, shows variant-row count, disabled with a hint when the product has no attributes / is not saved yet / Attribute Stock is not installed; product-listing icon already provided by Attribute Stock itself; stylesheet renamed global_stylesheet_zenx_admin_20261224j.css for cache busting.

## v1.0.29 (2026-12-24)

dark-mode inline-styled wells/panels readable - Products Price Manager Tax Class / Product Price Info (and Specials/Discounts) wells hard-code a pale-blue inline background that beat the dark surface while labels are forced near-white, leaving white labels on pale blue; dark well/panel/jumbotron/thumbnail/list-group surfaces now re-assert with !important, inline-styled wells keep a dark info tint, and labels/text inside wells, alerts and bg-* panels inherit the panel colour in dark and light; stylesheet renamed global_stylesheet_zenx_admin_20261224i.css for cache busting.

## v1.0.28 (2026-12-24)

inline alert legends no longer block text - stock <span class="alert"> legends (Products Price Manager *Category is Disabled / *Product is Disabled, product-edit status legends, preview-only notes) inherited block-alert padding (15px 18px), painting dark pills over the instruction lines around them; inline alerts now render as small inline-block pills with real line spacing, readable dark and light, block alerts unchanged; stylesheet renamed global_stylesheet_zenx_admin_20261224h.css for cache busting.

## v1.0.27 (2026-12-24)

exactly one editor Full Screen button per editor - the plain description textarea was tagged before CKEditor replaced it and the rich editor was tagged as well, stacking two blue Full Screen buttons (and drag grips) above the toolbar on category/product editors; the underlying textarea is now skipped when a rich editor sits in the same field wrapper, an editor already carrying a max bar is never given a second, and a dedupe sweep keeps only the last bar/grip per editor host; stylesheet renamed global_stylesheet_zenx_admin_20261224g.css for cache busting.

## v1.0.26 (2026-12-24)

editor maximize, CKEditor 4 style - the Full Screen button now sits in a header strip on the editor itself (every rich-text/description editor: product, category and all other editor screens) and expands that editor alone (toolbar + editable) to fill the viewport with internal scrolling; Restore or Esc returns it; the whole-page floating Full Screen pill from v1.0.21-v1.0.25 is removed, drag grip and internal scroll kept; stylesheet renamed global_stylesheet_zenx_admin_20261224f.css for cache busting.

## v1.0.25 (2026-12-24)

editor scroll fix - big description editors now have a fixed height with internal scrolling (overflow-y auto, capped to the viewport) instead of min-height only, which let the CKEditor 5 editable grow with content so the wheel did nothing and long text could only be reached by highlighting and arrow keys; source view and plain textareas scroll the same way, drag grip and remembered size are clamped to the viewport; Full Screen button is now a small floating pill bottom-right above Save/Cancel, always visible while editing with no bar covering text; stylesheet renamed global_stylesheet_zenx_admin_20261224e.css for cache busting.

## v1.0.24 (2026-12-24)

big description editors - CKEditor 5 lost the drag-resize and maximize CKEditor 4 had, so they are restored: description editors (product, category and other rich-text fields) now start full available width and tall with the label above instead of a narrow side column, a visible drag grip in the bottom-right corner resizes width and height (size remembered per browser), and the Full Screen button sits in normal flow at the top of the form with no sticky bar or overlay covering anything; in full screen the editor fills the viewport; stylesheet renamed global_stylesheet_zenx_admin_20261224d.css for cache busting.

## v1.0.23 (2026-12-24)

editor Full Screen toolbar no longer covers form fields - the sticky bar is now transparent, zero-height and click-through, so fields scrolling underneath (for example the category Pretty URL) stay visible and usable and only the blue Full Screen button floats at the right; stylesheet renamed global_stylesheet_zenx_admin_20261224c.css for cache busting.

## v1.0.22 (2026-12-24)

Full Screen button on all editor screens - category, manufacturer, EZ page, attribute/option, banner, coupon/special/featured, customer, order and module/settings editors, plus any other admin form carrying a rich-text editor, get the same blue Full Screen toggle in a sticky toolbar at the top of the editor form (product edit keeps its section-nav button; never two on one screen); click to fill the screen, click Exit Full Screen or press Esc to come back; display only, form/save untouched; stylesheet renamed global_stylesheet_zenx_admin_20261224b.css for cache busting.

## v1.0.21 (2026-12-24)

product editor Full Screen button in the section nav (right end) - click to fill the screen, click Exit Full Screen or press Esc to come back; display only, form/save/preview untouched; stylesheet renamed global_stylesheet_zenx_admin_20261224.css for cache busting.

## v1.0.20 (2026-12-23)

favorites survive a skin change - the settings page script ran before the footer observer that emits the favorites config and builds the sidebar, so it read an empty list and any skin save overwrote stored favorites with []; settings page now emits the saved favorites server-side, prefills the hidden field, defers the Favorites tab until the sidebar exists, and an empty favorites submit keeps the stored list (clear-all still submits []); Favorites section and stars also show on the stock menu when the skin is off, so changing or turning off the skin never hides them; stylesheet renamed global_stylesheet_zenx_admin_20261223c.css for cache busting.

## v1.0.19 (2026-12-23)

Favorites menu - a Favorites section at the top of the admin menu holding each admin login's most-used modules/pages; star button beside every submenu link pins/unpins immediately (hidden POST endpoint, security-token checked, granted to every admin profile, only ever writes the signed-in admin's own list), Tools > zenX Admin gains a Favorites tab to tick/remove/reorder the whole list with search; favorites stored per admin in a new favorites column on the prefs table (installer adds it, existing preferences preserved), session/security tokens stripped from stored links, relative admin links only, duplicates removed, capped at 50; count badge, empty-state hint, manage link, toast confirmation, collapsed-rail star icon, mobile/dark/reduced-motion styles; stylesheet renamed global_stylesheet_zenx_admin_20261223b.css for cache busting.

## v1.0.18 (2026-12-23)

manifest widened to Zen Cart 2.0.0-2.2.3; admin skin uses only the observer/global CSS-JS loaders present since 2.0.0 (cmd= admin routing also exists in 2.0.0), no core admin template overrides to port. No settings or data changes.

## v1.0.17 (2026-12-23)

clickable dashboard tiles - Orders today / Orders (7 days) open the orders list (newest first), Sales today / Sales (7 days) open the zenX Sales Report for the same period (today preset / custom last-7-days range matching the tile query), New customers today opens customers newest first, Low stock opens the low-stock report; whole card is the link with hover lift, keyboard focus ring and aria-labels, a tile whose destination plugin is not installed stays a plain card; also fixes the low-stock panel link constant (FILENAME_STATS_PRODUCTS_LOWSTOCK); stylesheet renamed global_stylesheet_zenx_admin_20261223.css for cache busting. Layout only - same numbers, same preferences, no schema change.

## v1.0.16 (2026-12-22)

icon buttons - clean inline-SVG icons (currentColor, so light/dark and every topbar theme stay readable) on the sidebar sections (icon chip + label; the collapsed sidebar is now a proper icon rail with tooltips instead of blank rows), topbar links, common action buttons (Save/Cancel/Delete/Edit/Add/Search/Preview/Print/Download/Refund/Hold and friends, short known-verb labels only), dashboard cards/panel headings/quick links, product-edit section nav and settings/plugin tabs. Decoration only: aria-hidden, label text and every link/form action unchanged, anything already carrying an icon is left alone, skin off = stock. Stylesheet renamed global_stylesheet_zenx_admin_20261222.css for cache busting. Layout only - same fields, same save handler, saved preferences unchanged.

## v1.0.15 (2026-12-21)

global dark-mode gaps closed generically for every admin/plugin page - .card and custom *-card panels, .bg-light/.bg-white islands and their inner text, muted/secondary text, list groups (action/disabled/active/contextual) and alerts (plain and variants, links/headings/close) now re-assert the dark surface with !important so plugin stylesheets and inline light backgrounds no longer leave white islands; screen only, print stays light, coloured surfaces keep their hue; stylesheet renamed global_stylesheet_zenx_admin_20261221c.css for cache busting. Settings page: leaving with unsaved changes now asks first (beforeunload guard tied to the unsaved-changes pill, cleared on save; the settings search box does not count as a change). Layout only - same fields, same save handler, saved preferences unchanged.

## v1.0.14 (2026-12-21)

settings page layout - Tools > zenX Admin reorganised into Appearance / Layout / Dashboard tabs (one section page at a time, deep-link hash, saves return to their tab), collapsible sections with labels/help left and fields right, settings search, expand/collapse, sticky tab bar and sticky save bar with unsaved-changes warning, dark/light readable; layout only, same fields and save handler, saved preferences unchanged.

## v1.0.13 (2026-12-21)

HTML editor dark mode - CKEditor 5 and TinyMCE no longer stay white in dark mode (order Comments, product Description, every editor field): toolbar, menu bar, dropdowns, dialogs, source view and editing surface follow the dark admin, light mode unchanged, saved HTML untouched; stylesheet renamed global_stylesheet_zenx_admin_20261221b.css for cache busting.

## v1.0.12 (2026-12-21)

dark-mode payment handling panels - Authorize.Net refund/capture/void boxes on the admin order page (Additional Payment Handling Options) hard-code a light inline background, leaving dark-mode light text unreadable on white; the skin now restyles that whole section (panel, labels, inputs, textarea, checkbox, buttons) in dark and light, stylesheet renamed global_stylesheet_zenx_admin_20261221.css for cache busting; whole admin order-edit page dark surfaces (Order Payments panel, record payment/refund forms, invoice buttons, tables, inputs) in dark mode, light unchanged; the Additional Payment Handling Options toggle is hidden when that section renders nothing (Authorize.Net panel stood down in favour of zenX Order Payments), other payment methods keep theirs.

## v1.0.11 (2026-12-21)

product-edit section classification - shipper fields now land in the Shipping section instead of More fields: zenX Elite Shipper fields (zenx_custom_field_value, zenx_elite_always_free_shipping, zenx_elite_never_free_shipping, zenx_elite_units_per_pallet) and legacy shipping_tag / individual_shipping_rate fields; shipping is classified before pricing so free-shipping flags go to Shipping, while price/cost/MAP/tax fields still go to Pricing.

## v1.0.10 (2026-12-21)

cross-tab admin activity sync - clicks, keys, touches, scrolling and mouse movement in any admin tab (and the POS register heartbeat) now reset the inactivity timer in every open admin tab via a shared localStorage/BroadcastChannel timestamp, so an idle tab no longer logs the whole session out while staff work in another tab; if all tabs sit idle the normal SESSION_TIMEOUT_ADMIN logout still happens, and the timeout length is unchanged. Runs for every signed-in admin whether or not the skin is enabled. Diagnostic badge with ?zenx_activity_test=1.

## v1.0.9 (2026-12-20)

dark-mode labels lightened - form labels/headings near-white (#f4f8fc), muted/help text and generated module label colours raised from grey to light on dark panels, light islands re-pinned dark; stylesheet renamed global_stylesheet_zenx_admin_20261220b.css for cache busting.

## v1.0.9 (2026-12-20)

global dark mode — generated overrides for every encapsulated plugin admin page (light surfaces to dark surface, status tints keep hue, dark text to light, light borders to dark), core element gaps (h5/h6, hr, search inputs, placeholders, select options, progress), screen-only so print stays light; POS register and Sales Report keep their own palettes.

## v1.0.7 (2026-12-17)

slim the topbar POS pill to match the Zen Books pill and search boxes (pinned height/padding/font-size/line-height; it inherited a taller line box and looked fatter than the rest).

## v1.0.6 (2026-12-17)

fix topbar date/time overlapping Search Customers at laptop widths - collapse and nav lists are now real flex containers (flex sizing was ignored under stock floats) and date/timezone breakpoints account for the sidebar.

## v1.0.5 (2026-12-17)

fix admin login card squished narrow on a stock/fresh install - login CSS now also styles the stock Zen Cart login markup (.login-main-div inside .container-fluid/Bootstrap column) instead of only the custom .login-card markup, pinning the container to card width so the flex body cannot shrink it.

## v1.0.4 (2026-12-17)

final rename sweep - Template Settings page CSS selectors renamed .jns-* to .zenx-* to match renamed markup, page-family map keys and cross-plugin filename constants updated to zenx_checks/zenx_house_credit/zenx_time_clock/zenx_template_settings and FILENAME_ZENX_* (Time Clock link was dead).

## v1.0.3 (2026-12-17)

plugin folder and all internal names renamed to zenX (ZenxAdminSkin folder, zenx_* admin page/files/classes/functions, zenx-* CSS/JS ids), with installer migration from the pre-rename registration, admin page, profile grants and stored setting helpers - configuration keys and zenx_ tables unchanged, delete the old plugin folder after installing;

## v1.0.2 (2026-12-17)

database tables renamed to zenx_ prefix (installer migrates legacy table names preserving data; uninstall/purge lists zenx_ tables only).

## v1.0.1 (2026-12-16)

fix fresh install (table constant), settings-form security-token check, array-shaped fields no longer fatal, dashboard widgets can be turned off and show independently of dashboard cards, clean uninstall (grants, preferences table and generated login stylesheet removed), settings page granted to Superuser profile only on install, store currency symbol on dashboard, zip ships as zc_plugins/ZenxAdminSkin/v1.0.1.

## v1.0.0 (2026-12-12)

initial release
## v1.0.50 (2026-12-30)

- Top header stays on one row at desktop widths: the admin search box shrinks to fit and Help / Map sits inline, so alert banners below the header are never covered. Narrow widths wrap cleanly, with page padding matched to the real header height.

## v1.0.49 (2026-12-30)

Admin search box in the top header (Ctrl+K) finds modules, pages, tabs and settings by plain words; results only list pages the signed-in admin may open. New Tools > zenX Admin Help / Map page lists everything your login may open, grouped by menu, filterable and printable. Settings in Tools > zenX Admin > Search & Map: search on/off, Help/Map on/off, placeholder text, max results, extra keywords (defaults shown beside each field).

## v1.0.51 (2026-12-30)

- Help / Map is now a floating bubble on every admin page (bottom-right above the order alerts by default, or bottom-left), draggable to anywhere, with an x to hide it for the session. Bubble on/off and position are settings in Tools > zenX Admin > Search & Map. The header Help / Map pill is gone, and the admin search box keeps a usable width so its placeholder stays readable on one header row.

## v1.0.52 (2026-12-30)

- New Tools > zenX House Cleaning page (data retention, Superuser only, findable in admin search by retention/archive/purge/cleanup/old quotes): per module - Quotes, Returns, Fraud Guard, Cart Abandonment history, Expiry batches, Sample Orders, Check drafts, Logs, db_cache - archive after days, purge after days, purge on/off (default OFF), export before purge on/off (default ON), defaults beside every field, and a read-only dry-run count of what would archive/purge today. Conservative defaults: quotes archive 365 / purge 1095 (drafts never sent purge after 365), cleared fraud 365/1095, expiry purge 365 after expiry, sample orders 365/1095, cart history kept 14 days, logs 30 days, db_cache 7 days. Never purged, shown plainly on the page: orders, order payments/refunds, Zen Books bills/payments/payroll, saved checks, house credit ledger, returns tied to a refund, converted quotes, fraud blocklist. Settings are ZENX_RETENTION_* configuration keys. Every save/run/archive/purge/skip writes an audit row shown on the page. Cron-ready runner at cron/zenx_house_cleaning_cron.php (dry-run by default; --run archives/purges only when the master switch and each module's purge switch are on, exports first where set, at most 500 records per module per run). Installing/upgrading deletes nothing and leaves every purge switch off.

## v1.0.53 - 2026-12-30
- House Cleaning Review records per module: exact would-archive/would-purge lists, search, pagination, CSV export, include/exclude, confirm-reviewed purge gate, Run confirm step with counts.
