<?php
/**
 * zenX Admin settings: per-admin colors / mode / cards.
 * @license GNU General Public License v2.0
 */
require 'includes/application_top.php';
require_once __DIR__ . '/includes/classes/ZenxAdminSkinManager.php';

$adminId = (int)($_SESSION['admin_id'] ?? 0);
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
    ZenxAdminSkinManager::savePrefs($adminId, [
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
    ]);
    $messageStack->add_session('zenX Admin settings saved for your login.', 'success');
    $zenxTab = in_array($_POST['zenx_tab'] ?? '', ['appearance', 'layout', 'dashboard'], true) ? $_POST['zenx_tab'] : 'appearance';
    zen_redirect(zen_href_link(FILENAME_ZENX_ADMIN_SKIN) . '#' . $zenxTab);
}
$prefs = ZenxAdminSkinManager::getPrefs($adminId);
$prefs['login_background'] = ZenxAdminSkinManager::getLoginBackground();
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
.zenx-as .zas-savebar{position:sticky;bottom:0;z-index:25;display:flex;gap:14px;align-items:center;flex-wrap:wrap;background:#fff;border:1px solid #dbe3ec;border-radius:12px;padding:13px 16px;margin-top:16px;box-shadow:0 -2px 10px rgba(0,0,0,.08);color:#1c2733}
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
     every admin can have their own. Turn the skin off and the stock admin is back, with one
     exception: if the Zen Books plugin is installed, its <strong>zenX Zen Books</strong> shortcut
     pill stays in the top header for signed-in admins whose profile may open Zen Books
     (checked with <code>check_page()</code>), even with the skin off. Uninstalling zenX Admin
     removes the pill and everything else, including saved settings (see the
     Uninstall section in the plugin README).</p>
  <?php echo zen_draw_form('zenx_admin', FILENAME_ZENX_ADMIN_SKIN, '', 'post', 'id="zenxAdminForm"'); ?>
  <input type="hidden" name="zenx_tab" id="zenxTabField" value="appearance">
  <nav class="zas-tabs" aria-label="zenX Admin settings">
    <button type="button" data-zas-tab="appearance" class="active">Appearance</button>
    <button type="button" data-zas-tab="layout">Layout</button>
    <button type="button" data-zas-tab="dashboard">Dashboard</button>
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
          <div><span class="zas-label">Header / topbar style</span><div class="zas-help">The header bar across the top, in your theme colors, for your login only. Glass and Minimal use dark text in light mode; Dark stays dark even in light mode.</div></div>
          <div>
            <?php
              $topbarStyles = [
                'gradient' => 'background:linear-gradient(90deg,#1b3a5c,#2f80ed);color:#fff;',
                'solid' => 'background:#1b3a5c;color:#fff;',
                'glass' => 'background:rgba(255,255,255,.72);color:#223;box-shadow:inset 0 0 0 1px #dbe4ef;',
                'minimal' => 'background:#fff;color:#223;box-shadow:inset 0 -2px 0 #e1e8f0;',
                'dark' => 'background:#11161d;color:#fff;box-shadow:inset 0 -2px 0 #2f80ed;',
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
      </div>
    </details>
    <details class="zas-section" open>
      <summary>Login screen</summary>
      <div class="zas-rows">
        <div class="zas-row" data-search="login screen background splash gradient plain dark sign in">
          <div><span class="zas-label">Login screen background</span><div class="zas-help">The sign-in screen background. This one is for <strong>everybody</strong> - nobody is signed in yet when it shows, so it can't be per-login. Everything else on this page is yours only.</div></div>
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

  <div class="zas-savebar">
    <button type="submit" name="zenx_admin_save" value="1" class="btn btn-primary">Save my settings</button>
    <span class="zas-unsaved" id="zenxUnsaved">Unsaved changes</span>
    <span>Settings apply to your admin login only (login background is store-wide).</span>
  </div>
  </form>
</div>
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
      if (e && e.target && e.target.id === 'zenxSettingsSearch') { return; }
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
})();
</script>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
