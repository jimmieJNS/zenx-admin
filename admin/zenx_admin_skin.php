<?php
if (!defined('IS_ADMIN_FLAG') && !is_file('includes/application_top.php')) { die('Illegal Access'); }
/**
 * zenX Admin settings: per-admin colors / mode / cards.
 * @license GNU General Public License v2.0
 */
require 'includes/application_top.php';
require_once __DIR__ . '/includes/classes/ZenxAdminSkinManager.php';

$adminId = (int)($_SESSION['admin_id'] ?? 0);
// Repair button: adds a missing settings table or column, keeping saved rows.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['zenx_repair_table'])) {
    if (isset($_SESSION['securityToken'], $_POST['securityToken']) && is_string($_POST['securityToken'])
            && hash_equals((string)$_SESSION['securityToken'], $_POST['securityToken'])) {
        // A refused CREATE/ALTER would normally stop on Zen Cart's error
        // page; keep going so our own message can explain it.
        $zenxDieOnErrors = $db->dieOnErrors;
        $db->dieOnErrors = false;
        try {
            ZenxAdminSkinManager::ensureSchema();
            $zenxRepaired = ZenxAdminSkinManager::schemaOk();
        } catch (Throwable $e) {
            $zenxRepaired = false;
        }
        $db->dieOnErrors = $zenxDieOnErrors;
        if ($zenxRepaired) {
            $messageStack->add_session('zenX Admin settings table repaired. Saved settings were kept.', 'success');
        } else {
            $messageStack->add_session('The settings table could not be repaired: the database user may not be allowed to create or alter tables.', 'error');
        }
    }
    zen_redirect(zen_href_link(FILENAME_ZENX_ADMIN_SKIN));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['zenx_admin_save'])) {
    // CSRF check. Core only validates the security token on POSTs
    // carrying an 'action' parameter, and this form sends none, so
    // the token zen_draw_form() puts in the form is checked here.
    // Without this, another web page could change a signed-in
    // admin's settings (and the store-wide login background).
    $zenxTokenOk = isset($_SESSION['securityToken'], $_POST['securityToken'])
        && is_string($_POST['securityToken'])
        && hash_equals((string)$_SESSION['securityToken'], $_POST['securityToken']);
    if (!$zenxTokenOk) {
        $messageStack->add_session('zenX Admin settings were NOT saved: the form security token was missing or invalid. Please reload the page and try again.', 'error');
        zen_redirect(zen_href_link(FILENAME_ZENX_ADMIN_SKIN));
    }
    // Scalar fields only: a field sent as an array (preset[],
    // login_background[], primary[], ...) falls back to its default
    // instead of causing a fatal error.
    $zenxPostStr = static function ($key, $fallback) {
        $v = $_POST[$key] ?? null;
        return is_string($v) ? $v : $fallback;
    };
    // Widget boxes: a browser sends nothing for an unchecked box, so
    // the submitted set is authoritative - build it from the known
    // widget keys actually present in the POST. Unchecked = off.
    $zenxWidgets = [];
    $zenxPostedWidgets = is_array($_POST['widgets'] ?? null) ? $_POST['widgets'] : [];
    foreach (array_keys(ZenxAdminSkinManager::widgetDefaults()) as $zenxWidgetKey) {
        if (!empty($zenxPostedWidgets[$zenxWidgetKey]) && is_scalar($zenxPostedWidgets[$zenxWidgetKey])) {
            $zenxWidgets[$zenxWidgetKey] = 1;
        }
    }
    $zenxLoginCssOk = ZenxAdminSkinManager::savePrefs($adminId, [
        'enabled' => !empty($_POST['enabled']),
        'preset' => $zenxPostStr('preset', 'navy'),
        'primary' => $zenxPostStr('primary', ''),
        'accent' => $zenxPostStr('accent', ''),
        'mode' => $zenxPostStr('mode', 'light'),
        'cards' => !empty($_POST['cards']),
        'stock_widgets' => !empty($_POST['stock_widgets']),
        'panels' => !empty($_POST['panels']),
        'panel_style' => $zenxPostStr('panel_style', 'cards'),
        'widgets' => $zenxWidgets,
        'menu_position' => $zenxPostStr('menu_position', 'left'),
        'login_background' => $zenxPostStr('login_background', 'splash'),
        'topbar_style' => $zenxPostStr('topbar_style', 'gradient'),
        'heading_style' => $zenxPostStr('heading_style', 'theme'),
        // Heading colour: 'theme' stores '' (follow the theme
        // primary), 'custom' stores the picked hex.
        'heading_color' => $zenxPostStr('heading_color_mode', 'theme') === 'custom'
            ? $zenxPostStr('heading_color', '') : '',
        // Favorites tab submits the whole ordered list as JSON;
        // absent or EMPTY (older form, or the tab script never ran)
        // = keep the stored list untouched. Clearing every favorite
        // in the tab submits '[]', which still counts. An empty
        // string must never wipe the list on a skin-only save.
        'favorites' => isset($_POST['favorites_json']) && is_string($_POST['favorites_json'])
            && trim($_POST['favorites_json']) !== ''
            ? $_POST['favorites_json'] : null,
    ]);
    // Listing active-icon colour is shop-wide (configuration table),
    // not per-login: 'theme' stores '' (follow the theme accent,
    // navy theme blue by default), 'custom' stores the picked hex.
    if (ZenxAdminSkinManager::$lastSaveOk) ZenxAdminSkinManager::saveListingIconColor(
        $zenxPostStr('listing_icon_color_mode', 'theme') === 'custom'
            ? $zenxPostStr('listing_icon_color', '') : '');
    if (ZenxAdminSkinManager::$lastSaveOk) ZenxAdminSkinManager::saveSearchSettings([
        'ZENX_ADMIN_SEARCH_ENABLED' => !empty($_POST['search_enabled']) ? '1' : '0',
        'ZENX_ADMIN_MAP_ENABLED' => !empty($_POST['map_enabled']) ? '1' : '0',
        'ZENX_ADMIN_MAP_BUBBLE_ENABLED' => !empty($_POST['bubble_enabled']) ? '1' : '0',
        'ZENX_ADMIN_MAP_BUBBLE_POSITION' => $zenxPostStr('bubble_position', 'bottom-right'),
        'ZENX_ADMIN_SEARCH_PLACEHOLDER' => $zenxPostStr('search_placeholder', ''),
        'ZENX_ADMIN_SEARCH_MAX_RESULTS' => $zenxPostStr('search_max_results', '12'),
        'ZENX_ADMIN_SEARCH_EXTRA_KEYWORDS' => $zenxPostStr('search_extra_keywords', ''),
    ]);
    if (!ZenxAdminSkinManager::$lastSaveOk) {
        $messageStack->add_session('zenX Admin settings were NOT saved: the settings table is missing or out of date. Nothing was changed. Do not uninstall: that removes every admin\'s settings and favorites. Press \'Repair settings table\' on this page, then save again.', 'error');
    } elseif ($zenxLoginCssOk) {
        $messageStack->add_session('zenX Admin settings saved for your login.', 'success');
    } else {
        // The choice is saved, but the generated stylesheet the
        // login page loads could not be written - say so instead
        // of silently keeping the old background (v1.0.41).
        $messageStack->add_session('zenX Admin settings saved, but the login background stylesheet could not be written. Check that the plugin css folder (zc_plugins/ZenxAdminSkin/<version>/admin/includes/css) is writable by the web server, then save again.', 'warning');
    }
    $zenxTab = in_array($_POST['zenx_tab'] ?? '', ['appearance', 'layout', 'dashboard', 'favorites', 'searchmap'], true) ? $_POST['zenx_tab'] : 'appearance';
    zen_redirect(zen_href_link(FILENAME_ZENX_ADMIN_SKIN) . '#' . $zenxTab);
}
$prefs = ZenxAdminSkinManager::getPrefs($adminId);
$prefs['login_background'] = ZenxAdminSkinManager::getLoginBackground();
$zenxListingIconSetting = ZenxAdminSkinManager::listingIconColorSetting();
$zenxListingIconResolved = ZenxAdminSkinManager::listingIconColor($prefs['accent']);
$zenxSearchSettings = ZenxAdminSkinManager::searchSettings();
$presets = ZenxAdminSkinManager::presets();
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
<style>
/* v1.0.14 layout: sticky tabs, sections, save bar (Quote style) */
.zenx-as{max-width:1400px;padding:18px 22px 90px}
.zenx-as h1{color:var(--zenx-primary,#1b3a5c);font-weight:700;margin-top:0}
body.zenx-admin-skin.zenx-dark .zenx-as h1{color:#fff}
.zenx-as .zas-sub{opacity:.78;margin:0 0 10px;max-width:980px}
.zenx-as .zas-tabs{display:flex;flex-wrap:wrap;gap:8px;margin:14px 0;position:sticky;top:0;z-index:30;padding:10px 0;background:#f4f6f9}
body.zenx-admin-skin.zenx-dark .zenx-as .zas-tabs{background:#161b22}
.zenx-as .zas-tabs button{padding:11px 26px;font-size:16px;font-weight:700;border-radius:999px;border:2px solid #2b6cb0;color:#2b6cb0;background:#fff;cursor:pointer}
.zenx-as .zas-tabs button:hover{background:#e8f1fa;color:#1d4e79}
.zenx-as .zas-tabs button.active{background:#2b6cb0;color:#fff}
body.zenx-admin-skin.zenx-dark .zenx-as .zas-tabs button{background:#1e242e;color:#8fc1f0;border-color:#8fc1f0}
body.zenx-admin-skin.zenx-dark .zenx-as .zas-tabs button:hover{background:#27313f;color:#bcd9f7}
body.zenx-admin-skin.zenx-dark .zenx-as .zas-tabs button.active{background:#2b6cb0;color:#fff;border-color:#2b6cb0}
.zenx-as .zas-toolbar{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin:0 0 6px}
.zenx-as .zas-toolbar .form-control{max-width:360px;flex:1 1 240px}
body.zenx-admin-skin.zenx-dark .zenx-as .form-control{background:#232b36;color:#dde3ea;border-color:#3a4452}
.zenx-as .zas-panel{display:none}
.zenx-as .zas-panel.active{display:block}
.zenx-as.no-js .zas-panel{display:block}
.zenx-as .zas-section{border:1px solid #dbe3ec;border-radius:12px;margin:14px 0;background:#fff;overflow:hidden;color:#1c2733;box-shadow:0 1px 4px rgba(0,0,0,.06)}
body.zenx-admin-skin.zenx-dark .zenx-as .zas-section{background:#1e242e;border-color:#39434f;color:#e2e8f0}
.zenx-as .zas-section>summary{cursor:pointer;font-size:17px;font-weight:700;padding:15px 18px;list-style:none}
.zenx-as .zas-section>summary::-webkit-details-marker{display:none}
.zenx-as .zas-section>summary:before{content:"\25B8 ";color:#2b6cb0}
.zenx-as .zas-section[open]>summary:before{content:"\25BE "}
.zenx-as .zas-rows{padding:2px 18px 14px}
.zenx-as .zas-row{display:grid;grid-template-columns:minmax(220px,1fr) minmax(240px,1.4fr);gap:18px;padding:13px 0;border-top:1px solid #e6edf4;align-items:start}
body.zenx-admin-skin.zenx-dark .zenx-as .zas-row{border-top-color:#333c48}
.zenx-as .zas-row .zas-label{font-weight:700;display:block;margin:0}
.zenx-as .zas-help{opacity:.72;font-size:13px;margin-top:3px;font-weight:400}
.zenx-as .zas-choices label{margin:0 18px 8px 0;font-weight:400;cursor:pointer}
.zenx-as .zas-swatch{display:inline-block;margin:0 14px 10px 0;text-align:center;cursor:pointer;font-weight:400}
.zenx-as .zas-swatch .zas-preview{margin:0 auto 4px}
.zenx-as .zas-swatch:has(input:checked) .zas-preview{outline:3px solid #2b6cb0;outline-offset:2px}
.zenx-as .zas-savebar{position:sticky;bottom:0;z-index:31;display:flex;gap:14px;align-items:center;flex-wrap:wrap;background:#fff;border:1px solid #dbe3ec;border-radius:12px;padding:13px 16px;margin-top:16px;box-shadow:0 -2px 10px rgba(0,0,0,.08);color:#1c2733}
body.zenx-admin-skin.zenx-dark .zenx-as .zas-savebar{background:#232b36;border-color:#39434f;color:#e2e8f0}
.zenx-as .zas-unsaved{display:none;font-weight:700;color:#92400e;background:#fef3c7;border-radius:999px;padding:5px 13px}
body.zenx-admin-skin.zenx-dark .zenx-as .zas-unsaved{color:#fde68a;background:#4a3a17}
.zenx-as .zas-unsaved.on{display:inline-block}
.zenx-as .btn{min-height:34px;border-radius:999px}
@media(max-width:760px){.zenx-as{padding:14px 12px 90px}.zenx-as .zas-row{grid-template-columns:1fr;gap:6px}.zenx-as .zas-tabs button{padding:9px 17px;font-size:15px}}
</style>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid zenx-as no-js" id="zenxAdminSettings">
  <h1>zenX Admin</h1>
  <p class="zas-sub">Pick your colors. These settings are saved for <strong>your admin login only</strong> -
     every admin can have their own. Two exceptions are shop-wide for everybody: the
     product-listing active-icon color and the login screen background. Turn the skin off and the stock admin is back, with one
     exception: if the Zen Books plugin is installed, its <strong>zenX Zen Books</strong> shortcut
     pill stays in the top header for signed-in admins whose profile may open Zen Books
     (checked with <code>check_page()</code>), even with the skin off. Uninstalling zenX Admin
     removes the pill and everything else, including saved settings (see the
     Uninstall section in the plugin README).</p>
  <?php if (!ZenxAdminSkinManager::schemaOk()) { ?>
    <?php echo zen_draw_form('zenx_repair', FILENAME_ZENX_ADMIN_SKIN, '', 'post'); ?>
      <div class="alert alert-warning">The settings table is missing or out of date, so settings cannot be saved.
        <button type="submit" name="zenx_repair_table" value="1" class="btn btn-warning">Repair settings table</button></div>
    </form>
  <?php } ?>
  <?php echo zen_draw_form('zenx_admin', FILENAME_ZENX_ADMIN_SKIN, '', 'post', 'id="zenxAdminForm"'); ?>
  <input type="hidden" name="zenx_tab" id="zenxTabField" value="appearance">
  <nav class="zas-tabs" aria-label="zenX Admin settings">
    <button type="button" data-zas-tab="appearance" class="active">Appearance</button>
    <button type="button" data-zas-tab="layout">Layout</button>
    <button type="button" data-zas-tab="dashboard">Dashboard</button>
    <button type="button" data-zas-tab="favorites">Favorites</button>
    <button type="button" data-zas-tab="searchmap">Search &amp; Map</button>
  </nav>
  <div class="zas-toolbar">
    <input type="search" class="form-control" id="zenxSettingsSearch" placeholder="Search settings..." aria-label="Search settings">
    <button type="button" class="btn btn-default" id="zenxExpandAll">Expand all</button>
    <button type="button" class="btn btn-default" id="zenxCollapseAll">Collapse all</button>
  </div>

  <div class="zas-panel active" data-zas-panel="appearance">
    <details class="zas-section" open>
      <summary>Skin</summary>
      <div class="zas-rows">
        <div class="zas-row" data-search="skin on enabled stock admin">
          <div><span class="zas-label">Skin on</span><div class="zas-help">Uncheck to go back to the stock admin look (the Zen Books shortcut pill stays, if that plugin is installed).</div></div>
          <div class="zas-choices"><label><input type="checkbox" name="enabled" value="1" <?php echo $prefs['enabled'] ? 'checked' : ''; ?>> Skin on</label></div>
        </div>
        <div class="zas-row" data-search="mode light dark">
          <div><span class="zas-label">Mode</span><div class="zas-help">Light or dark admin, for your login only.</div></div>
          <div class="zas-choices">
            <label><input type="radio" name="mode" value="light" <?php echo $prefs['mode'] === 'light' ? 'checked' : ''; ?>> Light</label>
            <label><input type="radio" name="mode" value="dark" <?php echo $prefs['mode'] === 'dark' ? 'checked' : ''; ?>> Dark</label>
          </div>
        </div>
      </div>
    </details>
    <details class="zas-section" open>
      <summary>Theme &amp; colors</summary>
      <div class="zas-rows">
        <div class="zas-row" data-search="theme preset navy teal burgundy forest charcoal purple slate custom colors">
          <div><span class="zas-label">Theme</span><div class="zas-help">Pick a theme swatch, or Custom and choose your own colors below.</div></div>
          <div>
            <?php foreach ($presets as $key => $preset): ?>
              <label class="zas-swatch">
                <span class="zas-preview" style="display:block;width:64px;height:40px;border-radius:8px;border:2px solid <?php echo $prefs['preset'] === $key ? '#000' : '#ccc'; ?>;background:linear-gradient(135deg,<?php echo $preset['primary']; ?> 55%,<?php echo $preset['accent']; ?> 55%);"></span>
                <input type="radio" name="preset" value="<?php echo $key; ?>" <?php echo $prefs['preset'] === $key ? 'checked' : ''; ?>>
                <?php echo $preset['label']; ?>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="zas-row" data-search="custom primary accent color header buttons links">
          <div><span class="zas-label">Custom colors</span><div class="zas-help">Used when the <strong>Custom</strong> theme is picked. Primary is the header/table headings; accent is buttons/links.</div></div>
          <div class="zas-choices">
            <label>Custom primary <input type="color" name="primary" value="<?php echo htmlspecialchars($prefs['primary'], ENT_QUOTES); ?>"></label>
            <label>Custom accent <input type="color" name="accent" value="<?php echo htmlspecialchars($prefs['accent'], ENT_QUOTES); ?>"></label>
          </div>
        </div>
        <div class="zas-row" data-search="listing action icon active color colour attributes sale meta image highlight">
          <div><span class="zas-label">Listing active-icon color</span><div class="zas-help">The filled color of active action icons on the product listing (A = attributes, $ = sale/discounts, * = meta tags, image icons). Inactive icons stay muted dashed. This one is <strong>shop-wide</strong> - every admin sees the same color. Default follows the theme accent (theme blue on the Navy theme); pick a preset or your own color to override it. The letter on the filled icon turns black or white automatically so it stays readable.</div></div>
          <div>
            <div class="zas-choices">
              <label><input type="radio" name="listing_icon_color_mode" value="theme" <?php echo $zenxListingIconSetting === '' ? 'checked' : ''; ?>> Theme accent (default)</label>
              <label><input type="radio" name="listing_icon_color_mode" value="custom" <?php echo $zenxListingIconSetting !== '' ? 'checked' : ''; ?>> My color</label>
              <label>Color <input type="color" name="listing_icon_color" id="zenxListingIconColor" value="<?php echo htmlspecialchars($zenxListingIconResolved, ENT_QUOTES); ?>"></label>
            </div>
            <div style="margin:4px 0 8px">
              <?php foreach (ZenxAdminSkinManager::listingIconColorPresets() as $zenxPresetHex => $zenxPresetLabel): ?>
                <?php if ($zenxPresetHex === '') continue; ?>
                <button type="button" class="btn btn-default" data-zenx-icon-preset="<?php echo $zenxPresetHex; ?>" title="<?php echo htmlspecialchars($zenxPresetLabel, ENT_QUOTES); ?>" style="padding:4px 10px;margin:0 6px 6px 0"><span style="display:inline-block;width:14px;height:14px;border-radius:50%;vertical-align:-2px;margin-right:6px;background:<?php echo $zenxPresetHex; ?>"></span><?php echo htmlspecialchars($zenxPresetLabel, ENT_QUOTES); ?></button>
              <?php endforeach; ?>
            </div>
            <div aria-hidden="true">
              <?php foreach (['A', '$', '*'] as $zenxPreviewGlyph): ?>
                <span class="zenx-icon-preview" style="display:inline-block;min-width:34px;text-align:center;padding:5px 10px;margin-right:4px;border-radius:999px;font-weight:800;background:<?php echo $zenxListingIconResolved; ?>;color:<?php echo ZenxAdminSkinManager::contrastText($zenxListingIconResolved); ?>"><?php echo $zenxPreviewGlyph; ?></span>
              <?php endforeach; ?>
              <span style="opacity:.72;font-size:13px">active</span>
              <span style="display:inline-block;min-width:34px;text-align:center;padding:5px 10px;margin:0 4px 0 12px;border-radius:999px;background:#fff;color:#5d6a7c;border:1px dashed #c3cedb">A</span>
              <span style="opacity:.72;font-size:13px">not active</span>
            </div>
            <script>
            (function () {
              var picker = document.getElementById('zenxListingIconColor');
              if (!picker) { return; }
              var previews = document.querySelectorAll('.zenx-icon-preview');
              function textOn(hex) {
                var lum = 0, w = [0.2126, 0.7152, 0.0722];
                for (var i = 0; i < 3; i++) {
                  var c = parseInt(hex.substr(1 + i * 2, 2), 16) / 255;
                  lum += w[i] * (c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4));
                }
                return lum > 0.35 ? '#14181f' : '#ffffff';
              }
              function paint(hex) {
                previews.forEach(function (el) {
                  el.style.background = hex;
                  el.style.color = textOn(hex);
                });
              }
              function chooseCustom(hex) {
                var radio = document.querySelector('input[name="listing_icon_color_mode"][value="custom"]');
                if (radio) { radio.checked = true; }
                picker.value = hex;
                paint(hex);
                picker.dispatchEvent(new Event('change', { bubbles: true }));
              }
              picker.addEventListener('input', function () { chooseCustom(picker.value); });
              document.querySelectorAll('[data-zenx-icon-preset]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                  chooseCustom(btn.getAttribute('data-zenx-icon-preset'));
                });
              });
            })();
            </script>
          </div>
        </div>
      </div>
    </details>
  </div>

  <div class="zas-panel" data-zas-panel="layout">
    <details class="zas-section" open>
      <summary>Menu &amp; header</summary>
      <div class="zas-rows">
        <div class="zas-row" data-search="menu position left right sidebar top bottom bar">
          <div><span class="zas-label">Menu position</span><div class="zas-help">Where the main menu sits, for your login only. On phones/tablets it becomes a slide-in menu from the side.</div></div>
          <div class="zas-choices">
            <?php foreach (['left' => 'Left sidebar', 'right' => 'Right sidebar', 'top' => 'Top bar', 'bottom' => 'Bottom bar'] as $key => $label): ?>
              <label><input type="radio" name="menu_position" value="<?php echo $key; ?>" <?php echo ($prefs['menu_position'] ?? 'left') === $key ? 'checked' : ''; ?>> <?php echo $label; ?></label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="zas-row" data-search="header topbar style gradient solid glass minimal dark">
          <div><span class="zas-label">Header / topbar style</span><div class="zas-help">The header bar across the top and the menu bar, in your theme colors, for your login only. Glass and Minimal use dark text in light mode; Dark stays dark even in light mode. Picking a style previews it on the header above right away - Save to keep it.</div></div>
          <div>
            <?php
              $topbarStyles = [
                'gradient' => 'background:linear-gradient(90deg,var(--zenx-primary,#1b3a5c),var(--zenx-accent,#2f80ed));color:#fff;',
                'solid' => 'background:var(--zenx-primary,#1b3a5c);color:#fff;',
                'glass' => 'background:rgba(255,255,255,.72);color:#223;box-shadow:inset 0 0 0 1px #dbe4ef;',
                'minimal' => 'background:#fff;color:#223;box-shadow:inset 0 -2px 0 #e1e8f0;',
                'dark' => 'background:#11161d;color:#fff;box-shadow:inset 0 -2px 0 var(--zenx-accent,#2f80ed);',
              ];
              foreach (ZenxAdminSkinManager::topbarStyles() as $key => $label): ?>
              <label class="zas-swatch">
                <span class="zas-preview" style="display:flex;align-items:center;padding:0 10px;width:110px;height:34px;border-radius:8px;overflow:hidden;border:2px solid <?php echo ($prefs['topbar_style'] ?? 'gradient') === $key ? '#000' : '#ccc'; ?>;font-size:12px;font-weight:700;<?php echo $topbarStyles[$key]; ?>">Store name</span>
                <input type="radio" name="topbar_style" value="<?php echo $key; ?>" <?php echo ($prefs['topbar_style'] ?? 'gradient') === $key ? 'checked' : ''; ?>>
                <?php echo $label; ?>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="zas-row" data-search="table page heading style color blue bar gradient solid glass minimal dark">
          <div><span class="zas-label">Table / page heading style</span><div class="zas-help">The blue heading bar over tables and panels on admin pages, set separately from the header/topbar above, for your login only. <strong>Theme</strong> is the original theme gradient. The other styles use the heading color below - pick <strong>My color</strong> to set it yourself, or leave it on Theme color. Picking a style or color previews it below right away - Save to keep it.</div></div>
          <div>
            <?php
              $headingStyles = [
                'theme' => 'background:linear-gradient(90deg,var(--zenx-bar-a,#1b3a5c),var(--zenx-bar-b,#2471d4));color:var(--zenx-bar-text,#fff);',
                'gradient' => 'background:linear-gradient(90deg,var(--zenx-bar-a,#1b3a5c),var(--zenx-bar-g,#3f5a78));color:var(--zenx-bar-text,#fff);',
                'solid' => 'background:var(--zenx-bar-a,#1b3a5c);color:var(--zenx-bar-text,#fff);',
                'glass' => 'background:color-mix(in srgb,var(--zenx-heading,#1b3a5c) 18%,transparent);color:var(--zenx-ink,#1b3a5c);box-shadow:inset 0 0 0 1px color-mix(in srgb,var(--zenx-heading,#1b3a5c) 35%,transparent);',
                'minimal' => 'background:#fff;color:var(--zenx-ink,#1b3a5c);box-shadow:inset 0 -2px 0 var(--zenx-heading,#1b3a5c);',
                'dark' => 'background:#11161d;color:#fff;box-shadow:inset 0 -2px 0 var(--zenx-heading,#1b3a5c);',
              ];
              foreach (ZenxAdminSkinManager::headingStyles() as $key => $label): ?>
              <label class="zas-swatch">
                <span class="zas-preview" style="display:flex;align-items:center;padding:0 10px;width:110px;height:34px;border-radius:8px;overflow:hidden;border:2px solid <?php echo ($prefs['heading_style'] ?? 'theme') === $key ? '#000' : '#ccc'; ?>;font-size:12px;font-weight:700;<?php echo $headingStyles[$key]; ?>">DATE&nbsp;&nbsp;TOTAL</span>
                <input type="radio" name="heading_style" value="<?php echo $key; ?>" <?php echo ($prefs['heading_style'] ?? 'theme') === $key ? 'checked' : ''; ?>>
                <?php echo $label; ?>
              </label>
            <?php endforeach; ?>
            <div class="zas-choices" style="margin-top:6px">
              <label><input type="radio" name="heading_color_mode" value="theme" <?php echo empty($prefs['heading_color']) ? 'checked' : ''; ?>> Theme color</label>
              <label><input type="radio" name="heading_color_mode" value="custom" <?php echo !empty($prefs['heading_color']) ? 'checked' : ''; ?>> My color</label>
              <label>Heading color <input type="color" name="heading_color" id="zenxHeadingColor" value="<?php echo htmlspecialchars(!empty($prefs['heading_color']) ? $prefs['heading_color'] : $prefs['primary'], ENT_QUOTES); ?>"></label>
            </div>
            <div style="margin:4px 0 8px">
              <?php foreach (ZenxAdminSkinManager::listingIconColorPresets() as $zenxPresetHex => $zenxPresetLabel): ?>
                <?php if ($zenxPresetHex === '') continue; ?>
                <button type="button" class="btn btn-default" data-zenx-heading-preset="<?php echo $zenxPresetHex; ?>" title="<?php echo htmlspecialchars($zenxPresetLabel, ENT_QUOTES); ?>" style="padding:4px 10px;margin:0 6px 6px 0"><span style="display:inline-block;width:14px;height:14px;border-radius:50%;vertical-align:-2px;margin-right:6px;background:<?php echo $zenxPresetHex; ?>"></span><?php echo htmlspecialchars($zenxPresetLabel, ENT_QUOTES); ?></button>
              <?php endforeach; ?>
            </div>
            <div id="zenxHeadingPreview" aria-hidden="true" style="display:flex;gap:28px;align-items:center;padding:12px 14px;border-radius:10px;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.04em">
              <span>Date</span><span>Orders</span><span>Sales total</span><span>Deposit $</span>
            </div>
            <div class="zas-help">Preview - this is the heading bar as it will look over tables and panels.</div>
          </div>
        </div>
      </div>
    </details>
    <details class="zas-section" open>
      <summary>Login screen</summary>
      <div class="zas-rows">
        <div class="zas-row" data-search="login screen background splash gradient plain dark sign in">
          <div><span class="zas-label">Login screen background</span><div class="zas-help">The sign-in screen background. This one is for <strong>everybody</strong> - nobody is signed in yet when it shows, so it can't be per-login. The listing active-icon color is shop-wide too; everything else on this page is yours only.</div></div>
          <div>
            <?php
              $loginBgStyles = [
                'splash' => 'background:linear-gradient(145deg,#0d2138,#1b3a5c 55%,#2f80ed);color:rgba(255,255,255,.75);',
                'gradient' => 'background:linear-gradient(145deg,#0d2138,#1b3a5c 55%,#2f80ed);color:transparent;',
                'plain' => 'background:#eef2f7;color:transparent;',
                'dark' => 'background:linear-gradient(145deg,#05080d,#101a26);color:transparent;',
              ];
              foreach (ZenxAdminSkinManager::loginBackgrounds() as $key => $label): ?>
              <label class="zas-swatch">
                <span class="zas-preview" style="display:flex;align-items:flex-end;justify-content:flex-end;width:96px;height:56px;padding:2px 6px;border-radius:8px;overflow:hidden;border:2px solid <?php echo $prefs['login_background'] === $key ? '#000' : '#ccc'; ?>;font-size:20px;font-weight:900;letter-spacing:-1px;<?php echo $loginBgStyles[$key]; ?>">zenX</span>
                <input type="radio" name="login_background" value="<?php echo $key; ?>" <?php echo $prefs['login_background'] === $key ? 'checked' : ''; ?>>
                <?php echo $label; ?>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </details>
  </div>

  <div class="zas-panel" data-zas-panel="dashboard">
    <details class="zas-section" open>
      <summary>Dashboard cards &amp; panels</summary>
      <div class="zas-rows">
        <div class="zas-row" data-search="dashboard cards admin home orders sales low stock">
          <div><span class="zas-label">Dashboard cards</span><div class="zas-help">Orders/sales (7 days) and low-stock cards plus recent orders on the admin home page.</div></div>
          <div class="zas-choices"><label><input type="checkbox" name="cards" value="1" <?php echo $prefs['cards'] ? 'checked' : ''; ?>> Dashboard cards on admin home</label></div>
        </div>
        <div class="zas-row" data-search="chart orders by status recent orders panels stock widgets kpi">
          <div><span class="zas-label">Stock panels</span><div class="zas-help">Uncheck for a clean dashboard with just the zenX cards and recent orders list. The stock colored KPI bars stay hidden either way while cards are on - the cards already show those numbers.</div></div>
          <div class="zas-choices"><label><input type="checkbox" name="stock_widgets" value="1" <?php echo !empty($prefs['stock_widgets']) ? 'checked' : ''; ?>> Chart / orders-by-status / recent-orders panels (zenX styled)</label></div>
        </div>
        <div class="zas-row" data-search="extra panels blank middle dashboard widgets">
          <div><span class="zas-label">Extra panels</span><div class="zas-help">The extra panels show on the admin home whether or not the dashboard cards above are on.</div></div>
          <div class="zas-choices"><label><input type="checkbox" name="panels" value="1" <?php echo !empty($prefs['panels']) ? 'checked' : ''; ?>> Extra panels in the blank middle of the dashboard</label></div>
        </div>
      </div>
    </details>
    <details class="zas-section" open>
      <summary>Dashboard widgets</summary>
      <div class="zas-rows">
        <div class="zas-row" data-search="widgets sales tax house credit low stock recent customers quick links">
          <div><span class="zas-label">Widgets</span><div class="zas-help">Pick which widgets show. House credit only appears if that plugin is installed; tax transfers show when Zen Books is installed. Saved for your login only.</div></div>
          <div class="zas-choices">
            <?php
              $widgetLabels = ['tax' => 'Sales tax to set aside', 'house_credit' => 'House credit balances',
                  'low_stock' => 'Low stock list', 'recent_customers' => 'Recent customers',
                  'quick_links' => 'Quick links'];
              foreach ($widgetLabels as $key => $label): ?>
              <label><input type="checkbox" name="widgets[<?php echo $key; ?>]" value="1" <?php echo !empty($prefs['widgets'][$key]) ? 'checked' : ''; ?>> <?php echo $label; ?></label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="zas-row" data-search="widget style cards list compact">
          <div><span class="zas-label">Widget style</span><div class="zas-help">How the dashboard widgets are laid out.</div></div>
          <div class="zas-choices">
            <?php foreach (['cards' => 'Cards', 'list' => 'List', 'compact' => 'Compact'] as $key => $label): ?>
              <label><input type="radio" name="panel_style" value="<?php echo $key; ?>" <?php echo ($prefs['panel_style'] ?? 'cards') === $key ? 'checked' : ''; ?>> <?php echo $label; ?></label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </details>
  </div>


  <div class="zas-panel" data-zas-panel="favorites">
    <details class="zas-section" open>
      <summary>Favorites menu</summary>
      <div class="zas-rows">
        <div class="zas-row" data-search="favorites pinned menu modules star shortcuts" style="grid-template-columns:1fr">
          <div>
            <span class="zas-label">Your favorite modules</span>
            <div class="zas-help">Pinned links show in the <strong>Favorites</strong> section at the top of the admin menu, for your login only.
              You can also pin any link with the &#9734; beside it in the menu. Tick links below to add them, untick to remove,
              and use the arrows to put them in the order you want. Save when done.</div>
            <h3 style="margin:16px 0 8px">Pinned now</h3>
            <div id="zenxFavCurrent"></div>
            <h3 style="margin:20px 0 8px">All menu links</h3>
            <input type="search" class="form-control" id="zenxFavSearch" placeholder="Search menu links..." aria-label="Search menu links" style="max-width:360px;margin-bottom:10px">
            <div id="zenxFavAll"></div>
            <input type="hidden" name="favorites_json" id="zenxFavJson" value="<?php echo htmlspecialchars(json_encode($prefs['favorites'] ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES); ?>">
            <noscript><div class="zas-help">Turn on JavaScript to manage favorites here, or use the stars in the menu.</div></noscript>
          </div>
        </div>
      </div>
    </details>
  </div>

  <div class="zas-savebar">
    <button type="submit" name="zenx_admin_save" value="1" class="btn btn-primary">Save my settings</button>
    <span class="zas-unsaved" id="zenxUnsaved">Unsaved changes</span>
    <span>Settings apply to your admin login only (login background is store-wide).</span>
  </div>
  </form>
</div>
<script>
// Favorites for the tab below, straight from this admin's saved
// prefs. This page's script runs BEFORE the footer observer that
// normally emits __zenxFavConfig (and builds the sidebar), so
// reading only the observer's config saw an empty list and a
// skin-only save then overwrote the stored favorites with [].
window.__zenxFavConfig = window.__zenxFavConfig || {};
window.__zenxFavConfig.favorites = <?php echo json_encode($prefs['favorites'] ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
</script>
<script>
(function () {
  var root = document.getElementById('zenxAdminSettings');
  if (!root) { return; }
  root.classList.remove('no-js');
  var tabs = root.querySelectorAll('[data-zas-tab]');
  var panels = root.querySelectorAll('[data-zas-panel]');
  var tabField = document.getElementById('zenxTabField');
  function show(name) {
    var found = false;
    panels.forEach(function (p) {
      var on = p.getAttribute('data-zas-panel') === name;
      p.classList.toggle('active', on);
      if (on) { found = true; }
    });
    if (!found) { name = 'appearance'; panels[0].classList.add('active'); }
    tabs.forEach(function (t) { t.classList.toggle('active', t.getAttribute('data-zas-tab') === name); });
    if (tabField) { tabField.value = name; }
    if (history.replaceState) { history.replaceState(null, '', '#' + name); }
  }
  tabs.forEach(function (t) {
    t.addEventListener('click', function () { show(t.getAttribute('data-zas-tab')); });
  });
  show((location.hash || '').replace('#', '') || 'appearance');

  var form = document.getElementById('zenxAdminForm');
  var unsaved = document.getElementById('zenxUnsaved');
  if (form && unsaved) {
    var dirty = false;
    var markDirty = function (e) {
      // The settings search box sits inside the form but saves
      // nothing - typing in it is not an unsaved change.
      if (e && e.target && (e.target.id === 'zenxSettingsSearch' || e.target.id === 'zenxFavSearch')) { return; }
      dirty = true;
      unsaved.classList.add('on');
    };
    form.addEventListener('input', markDirty);
    form.addEventListener('change', markDirty);
    form.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (e) {
      if (dirty) { e.preventDefault(); e.returnValue = ''; }
    });
  }
  var sections = root.querySelectorAll('.zas-section');
  var expand = document.getElementById('zenxExpandAll');
  var collapse = document.getElementById('zenxCollapseAll');
  if (expand) { expand.addEventListener('click', function () { sections.forEach(function (s) { s.open = true; }); }); }
  if (collapse) { collapse.addEventListener('click', function () { sections.forEach(function (s) { s.open = false; }); }); }

  var search = document.getElementById('zenxSettingsSearch');
  if (search) {
    search.addEventListener('input', function () {
      var q = search.value.trim().toLowerCase();
      root.querySelectorAll('.zas-row').forEach(function (row) {
        var hit = !q || (row.getAttribute('data-search') || '').indexOf(q) !== -1
          || row.textContent.toLowerCase().indexOf(q) !== -1;
        row.style.display = hit ? '' : 'none';
        if (q && hit) {
          var panel = row.closest('[data-zas-panel]');
          if (panel) { show(panel.getAttribute('data-zas-panel')); }
          var section = row.closest('.zas-section');
          if (section) { section.open = true; }
        }
      });
      sections.forEach(function (s) {
        var any = false;
        s.querySelectorAll('.zas-row').forEach(function (r) { if (r.style.display !== 'none') { any = true; } });
        s.style.display = any ? '' : 'none';
      });
    });
  }

  // Live preview: picking a header/topbar style, mode, theme,
  // custom color or menu position restyles the real header/menu
  // above immediately, so the choice can be seen before saving.
  // Preview only - nothing is stored until Save; leaving without
  // saving keeps the saved look (the unsaved-changes guard above
  // still asks first). Skin off = no skin classes, nothing to
  // preview, and this stays out of the way.
  (function () {
    if (!document.body.classList.contains('zenx-admin-skin')) { return; }
    var presets = <?php echo json_encode($presets, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var topbarStyles = ['gradient', 'solid', 'glass', 'minimal', 'dark'];
    var headingStyles = ['theme', 'gradient', 'solid', 'glass', 'minimal', 'dark'];
    var menuPositions = ['left', 'right', 'top', 'bottom'];
    function swapClass(prefix, values, value) {
      [document.documentElement, document.body].forEach(function (el) {
        values.forEach(function (v) { el.classList.remove(prefix + v); });
        if (value) { el.classList.add(prefix + value); }
      });
    }
    function checkedValue(name) {
      var el = root.querySelector('input[name="' + name + '"]:checked');
      return el ? el.value : '';
    }
    function preview() {
      var style = checkedValue('topbar_style');
      if (topbarStyles.indexOf(style) !== -1) {
        swapClass('zenx-topbar-', topbarStyles, style);
      }
      var pos = checkedValue('menu_position');
      if (menuPositions.indexOf(pos) !== -1) {
        swapClass('zenx-menu-', menuPositions, pos);
      }
      var dark = checkedValue('mode') === 'dark';
      document.documentElement.classList.toggle('zenx-dark', dark);
      document.body.classList.toggle('zenx-dark', dark);
      var preset = checkedValue('preset');
      var primary = '', accent = '';
      if (preset === 'custom') {
        var p = root.querySelector('input[name="primary"]');
        var a = root.querySelector('input[name="accent"]');
        primary = p ? p.value : '';
        accent = a ? a.value : '';
      } else if (presets[preset]) {
        primary = presets[preset].primary;
        accent = presets[preset].accent;
      }
      if (/^#[0-9a-f]{6}$/i.test(primary)) {
        document.documentElement.style.setProperty('--zenx-primary', primary);
      }
      if (/^#[0-9a-f]{6}$/i.test(accent)) {
        document.documentElement.style.setProperty('--zenx-accent', accent);
      }
      // Table / page heading: style class + colour variables,
      // previewed on the sample heading bar in the setting and
      // on any real heading bar on this page.
      var hStyle = checkedValue('heading_style');
      if (headingStyles.indexOf(hStyle) !== -1) {
        swapClass('zenx-heading-', headingStyles, hStyle);
      }
      var hCustom = checkedValue('heading_color_mode') === 'custom';
      [document.documentElement, document.body].forEach(function (el) {
        el.classList.toggle('zenx-heading-custom', hCustom);
      });
      var hPicker = root.querySelector('input[name="heading_color"]');
      var heading = hCustom && hPicker ? hPicker.value : primary;
      function textOn(hex) {
        var lum = 0, w = [0.2126, 0.7152, 0.0722];
        for (var i = 0; i < 3; i++) {
          var c = parseInt(hex.substr(1 + i * 2, 2), 16) / 255;
          lum += w[i] * (c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4));
        }
        return lum > 0.35 ? '#14181f' : '#ffffff';
      }
      if (/^#[0-9a-f]{6}$/i.test(heading)) {
        document.documentElement.style.setProperty('--zenx-heading', heading);
        document.documentElement.style.setProperty('--zenx-heading-text', textOn(heading));
        var rgb = function (h) { return [1, 3, 5].map(function (i) { return parseInt(h.substr(i, 2), 16); }); };
        var mixHex = function (x, y, t) {
          var p = rgb(x), q = rgb(y);
          return '#' + p.map(function (v, i) { return ('0' + Math.round(v * (1 - t) + q[i] * t).toString(16)).slice(-2); }).join('');
        };
        var lumOf = function (h) {
          return rgb(h).reduce(function (sum, v, i) {
            v /= 255;
            return sum + [0.2126, 0.7152, 0.0722][i] * (v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4));
          }, 0);
        };
        var ratio = function (x, y) { var p = lumOf(x), q = lumOf(y); return (Math.max(p, q) + 0.05) / (Math.min(p, q) + 0.05); };
        var readable = function (color, against, toward) {
          for (var t = 0; t <= 1; t += 0.04) {
            var c = mixHex(color, toward, t);
            if (against.every(function (o) { return ratio(c, o) >= 4.6; })) { return c; }
          }
          return toward;
        };
        var text = ratio(heading, '#ffffff') >= 3.5 ? '#ffffff' : '#101318';
        var away = text === '#ffffff' ? '#000000' : '#ffffff';
        var barA = readable(heading, [text], away);
        var vars = {
          'bar-a': barA,
          'bar-b': readable(/^#[0-9a-f]{6}$/i.test(accent) ? accent : '#2f80ed', [text], away),
          'bar-g': readable(mixHex(barA, text, 0.22), [text], away),
          'bar-text': text,
          'primary': readable(/^#[0-9a-f]{6}$/i.test(primary) ? primary : '#1b3a5c', ['#ffffff', '#eef3f9'], '#000000'),
          'ink': readable(heading, ['#f4f6f9', mixHex('#f4f6f9', heading, 0.18)], '#000000'),
          'ink-dark': readable(heading, ['#1e242e', mixHex('#1e242e', heading, 0.18)], '#ffffff'),
          'top-a': readable(/^#[0-9a-f]{6}$/i.test(primary) ? primary : '#1b3a5c', ['#ffffff'], '#000000'),
          'top-b': readable(/^#[0-9a-f]{6}$/i.test(accent) ? accent : '#2f80ed', ['#ffffff'], '#000000'),
          'link': readable(/^#[0-9a-f]{6}$/i.test(accent) ? accent : '#2f80ed', ['#f4f6f9', '#e9eef5'], '#000000')
        };
        Object.keys(vars).forEach(function (k) { document.documentElement.style.setProperty('--zenx-' + k, vars[k]); });
      }
      var strip = document.getElementById('zenxHeadingPreview');
      if (strip && /^#[0-9a-f]{6}$/i.test(heading)) {
        var mix = function (pct, other) {
          return 'color-mix(in srgb,' + heading + ' ' + pct + '%,' + other + ')';
        };
        strip.style.boxShadow = 'none';
        if (hStyle === 'theme' || hStyle === 'gradient' || hStyle === 'solid') {
          // Same readable colours the saved page uses.
          var from = 'var(--zenx-bar-a)';
          strip.style.background = hStyle === 'solid' ? from
            : 'linear-gradient(90deg,' + from + ',var(--zenx-bar-' + (hStyle === 'theme' ? 'b' : 'g') + '))';
          strip.style.color = 'var(--zenx-bar-text)';
        } else if (hStyle === 'glass') {
          strip.style.background = mix(18, 'transparent');
          strip.style.color = dark ? 'var(--zenx-ink-dark)' : 'var(--zenx-ink)';
          strip.style.boxShadow = 'inset 0 0 0 1px ' + mix(35, 'transparent');
        } else if (hStyle === 'minimal') {
          strip.style.background = dark ? '#1e242e' : '#ffffff';
          strip.style.color = dark ? 'var(--zenx-ink-dark)' : 'var(--zenx-ink)';
          strip.style.boxShadow = 'inset 0 -2px 0 ' + heading;
        } else if (hStyle === 'dark') {
          strip.style.background = '#11161d';
          strip.style.color = '#ffffff';
          strip.style.boxShadow = 'inset 0 -2px 0 ' + heading;
        }
      }
    }
    ['topbar_style', 'mode', 'preset', 'menu_position', 'heading_style', 'heading_color_mode'].forEach(function (name) {
      root.querySelectorAll('input[name="' + name + '"]').forEach(function (el) {
        el.addEventListener('change', preview);
      });
    });
    ['primary', 'accent'].forEach(function (name) {
      var el = root.querySelector('input[name="' + name + '"]');
      if (el) { el.addEventListener('input', preview); }
    });
    var hPickerEl = root.querySelector('input[name="heading_color"]');
    if (hPickerEl) {
      hPickerEl.addEventListener('input', function () {
        var radio = root.querySelector('input[name="heading_color_mode"][value="custom"]');
        if (radio) { radio.checked = true; }
        preview();
      });
    }
    root.querySelectorAll('[data-zenx-heading-preset]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var radio = root.querySelector('input[name="heading_color_mode"][value="custom"]');
        if (radio) { radio.checked = true; }
        if (hPickerEl) { hPickerEl.value = btn.getAttribute('data-zenx-heading-preset'); }
        preview();
        btn.dispatchEvent(new Event('change', { bubbles: true }));
      });
    });
    preview();
  })();

  // Favorites tab: current pinned list (reorder/remove) + every
  // menu link as a checkbox, built from the sidebar menu DOM so it
  // matches this admin's permissions exactly. Deferred to
  // DOMContentLoaded: the sidebar is built by the footer observer
  // script, which runs after this one.
  function zenxInitFavoritesTab() {
    var currentEl = document.getElementById('zenxFavCurrent');
    var allEl = document.getElementById('zenxFavAll');
    var jsonEl = document.getElementById('zenxFavJson');
    if (!currentEl || !allEl || !jsonEl) { return; }
    var cfg = window.__zenxFavConfig || {};
    var favorites = Array.isArray(cfg.favorites) ? cfg.favorites.slice() : [];
    function cleanText(el) { return (el ? el.textContent : '').replace(/\s+/g, ' ').trim(); }
    function normHref(a) {
      var href = a.getAttribute('href') || '';
      if (!href || href.charAt(0) === '#' || /^javascript:/i.test(href)) { return ''; }
      try {
        var u = new URL(a.href, window.location.href);
        if (u.origin !== window.location.origin) { return ''; }
        var seg = u.pathname.split('/').filter(Boolean);
        href = (seg.length ? seg[seg.length - 1] : 'index.php') + u.search;
      } catch (e) {}
      return href.replace(/([?&])(zenAdminID|securityToken)=[^&]*/g, '$1')
                 .replace(/\?&/g, '?').replace(/&&+/g, '&').replace(/[?&]$/, '');
    }
    function isPinned(href) { return favorites.some(function (f) { return f.href === href; }); }
    function syncJson(markDirty) {
      jsonEl.value = JSON.stringify(favorites);
      if (markDirty) { jsonEl.dispatchEvent(new Event('input', { bubbles: true })); }
    }
    function renderCurrent() {
      currentEl.innerHTML = '';
      if (!favorites.length) {
        currentEl.innerHTML = '<div class="zas-help">Nothing pinned yet. Tick links below, or click the \u2606 beside a menu link.</div>';
      }
      favorites.forEach(function (f, i) {
        var row = document.createElement('div');
        row.className = 'zas-fav-current-row';
        row.style.cssText = 'display:flex;gap:8px;align-items:center;padding:7px 0;border-top:1px solid rgba(128,140,155,.25)';
        var name = document.createElement('span');
        name.style.cssText = 'flex:1 1 auto;font-weight:650';
        name.textContent = '\u2605 ' + f.label + (f.section ? '  (' + f.section + ')' : '');
        row.appendChild(name);
        [['\u2191', 'Move up', i === 0, function () {
            var t = favorites[i - 1]; favorites[i - 1] = favorites[i]; favorites[i] = t;
          }],
         ['\u2193', 'Move down', i === favorites.length - 1, function () {
            var t = favorites[i + 1]; favorites[i + 1] = favorites[i]; favorites[i] = t;
          }],
         ['Remove', 'Remove from Favorites', false, function () {
            favorites.splice(i, 1);
          }]].forEach(function (spec) {
          var b = document.createElement('button');
          b.type = 'button'; b.className = 'btn btn-default btn-sm';
          b.textContent = spec[0]; b.title = spec[1]; b.disabled = spec[2];
          b.addEventListener('click', function () {
            spec[3](); renderCurrent(); syncChecks(); syncJson(true);
          });
          row.appendChild(b);
        });
        currentEl.appendChild(row);
      });
    }
    var checkboxes = [];
    function syncChecks() {
      checkboxes.forEach(function (cb) { cb.checked = isPinned(cb.value); });
    }
    var side = document.getElementById('zenx-sidebar') || document.querySelector('nav.main-tier');
    if (side) {
      side.querySelectorAll('li.dropdown:not(.zenx-favorites-li)').forEach(function (sectionLi) {
        var section = cleanText(sectionLi.querySelector(':scope > a.dropdown-toggle'));
        var links = [];
        sectionLi.querySelectorAll(':scope > .dropdown-menu > li > a').forEach(function (a) {
          var href = normHref(a);
          var label = cleanText(a);
          if (href && label) { links.push({ label: label, href: href }); }
        });
        if (!links.length) { return; }
        var group = document.createElement('div');
        group.className = 'zas-fav-group';
        var h = document.createElement('h4');
        h.textContent = section;
        h.style.cssText = 'margin:14px 0 6px;font-size:14px;text-transform:uppercase;letter-spacing:.6px;opacity:.75';
        group.appendChild(h);
        links.forEach(function (link) {
          var lab = document.createElement('label');
          lab.className = 'zas-fav-choice';
          lab.style.cssText = 'display:inline-block;margin:0 18px 8px 0;font-weight:400;cursor:pointer';
          lab.setAttribute('data-fav-search', (section + ' ' + link.label).toLowerCase());
          var cb = document.createElement('input');
          cb.type = 'checkbox'; cb.value = link.href;
          cb.checked = isPinned(link.href);
          cb.addEventListener('change', function () {
            if (cb.checked) {
              if (!isPinned(link.href)) {
                favorites.push({ label: link.label, href: link.href, section: section });
              }
            } else {
              favorites = favorites.filter(function (f) { return f.href !== link.href; });
            }
            renderCurrent(); syncJson(true);
          });
          checkboxes.push(cb);
          lab.appendChild(cb);
          lab.appendChild(document.createTextNode(' ' + link.label));
          group.appendChild(lab);
        });
        allEl.appendChild(group);
      });
    }
    var favSearch = document.getElementById('zenxFavSearch');
    if (favSearch) {
      favSearch.addEventListener('input', function () {
        var q = favSearch.value.trim().toLowerCase();
        allEl.querySelectorAll('.zas-fav-choice').forEach(function (lab) {
          lab.style.display = (!q || lab.getAttribute('data-fav-search').indexOf(q) !== -1) ? '' : 'none';
        });
        allEl.querySelectorAll('.zas-fav-group').forEach(function (g) {
          var any = false;
          g.querySelectorAll('.zas-fav-choice').forEach(function (lab) {
            if (lab.style.display !== 'none') { any = true; }
          });
          g.style.display = any ? '' : 'none';
        });
      });
    }
    renderCurrent();
    syncJson(false);
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', zenxInitFavoritesTab);
  } else {
    zenxInitFavoritesTab();
  }
})();
</script>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
  <div class="zas-panel" data-zas-panel="searchmap">
    <details class="zas-section" open>
      <summary>Admin search &amp; Help/Map (shop-wide)</summary>
      <div class="zas-rows">
        <div class="zas-row" data-search="admin search box header find pages settings ctrl k">
          <div><span class="zas-label">Search box in header</span><div class="zas-help">Finds modules, pages, tabs and settings by plain words (box, expiry, check, fraud, sample, banner...). Only pages the signed-in admin may open are listed. Default: on.</div></div>
          <div class="zas-choices"><label><input type="checkbox" name="search_enabled" value="1" <?php echo $zenxSearchSettings['enabled'] ? 'checked' : ''; ?>> Show search box</label></div>
        </div>
        <div class="zas-row" data-search="help map where is everything guide">
          <div><span class="zas-label">Help / Map page</span><div class="zas-help">A Help / Map link in the header, and a page listing everything your login may open. Default: on.</div></div>
          <div class="zas-choices"><label><input type="checkbox" name="map_enabled" value="1" <?php echo $zenxSearchSettings['map_enabled'] ? 'checked' : ''; ?>> Show Help / Map</label></div>
        </div>
        <div class="zas-row" data-search="help map floating bubble button corner">
          <div><span class="zas-label">Floating Help / Map bubble</span><div class="zas-help">An extra floating button on every admin page. Drag it anywhere; the &times; hides it for this session. Default: off.</div></div>
          <div class="zas-choices"><label><input type="checkbox" name="bubble_enabled" value="1" <?php echo $zenxSearchSettings['bubble_enabled'] ? 'checked' : ''; ?>> Show bubble</label></div>
        </div>
        <div class="zas-row" data-search="help map bubble position corner left right">
          <div><span class="zas-label">Bubble position</span><div class="zas-help">Default: bottom-right (above order alerts).</div></div>
          <div><select class="form-control" name="bubble_position">
            <option value="bottom-right" <?php echo $zenxSearchSettings['bubble_position'] === 'bottom-right' ? 'selected' : ''; ?>>Bottom right</option>
            <option value="bottom-left" <?php echo $zenxSearchSettings['bubble_position'] === 'bottom-left' ? 'selected' : ''; ?>>Bottom left</option>
          </select></div>
        </div>
        <div class="zas-row" data-search="search placeholder text wording">
          <div><span class="zas-label">Search placeholder text</span><div class="zas-help">Default: Search admin pages &amp; settings...</div></div>
          <div><input type="text" class="form-control" name="search_placeholder" maxlength="120" value="<?php echo htmlspecialchars($zenxSearchSettings['placeholder'], ENT_QUOTES, 'UTF-8'); ?>"></div>
        </div>
        <div class="zas-row" data-search="search max results number">
          <div><span class="zas-label">Max search results</span><div class="zas-help">Default: 12 (3 to 50).</div></div>
          <div><input type="number" class="form-control" name="search_max_results" min="3" max="50" value="<?php echo (int)$zenxSearchSettings['max_results']; ?>"></div>
        </div>
        <div class="zas-row" data-search="extra keywords synonyms custom words">
          <div><span class="zas-label">Extra keywords</span><div class="zas-help">One per line: <code>plain words = cmd&amp;tab=settings | Label shown</code>. Default: blank.</div></div>
          <div><textarea class="form-control" name="search_extra_keywords" rows="4"><?php echo htmlspecialchars($zenxSearchSettings['extra_keywords'], ENT_QUOTES, 'UTF-8'); ?></textarea></div>
        </div>
      </div>
    </details>
  </div>

