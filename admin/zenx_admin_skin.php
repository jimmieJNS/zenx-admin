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
    zen_redirect(zen_href_link(FILENAME_ZENX_ADMIN_SKIN));
}
$prefs = ZenxAdminSkinManager::getPrefs($adminId);
$prefs['login_background'] = ZenxAdminSkinManager::getLoginBackground();
$presets = ZenxAdminSkinManager::presets();
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid">
  <h1>zenX Admin</h1>
  <p>Pick your colors. These settings are saved for <strong>your admin login only</strong> -
     every admin can have their own. Turn the skin off and the stock admin is back, with one
     exception: if the Zen Books plugin is installed, its <strong>zenX Zen Books</strong> shortcut
     pill stays in the top header for signed-in admins whose profile may open Zen Books
     (checked with <code>check_page()</code>), even with the skin off. Uninstalling zenX Admin
     removes the pill and everything else, including saved settings (see the
     Uninstall section in the plugin README).</p>
  <?php echo zen_draw_form('zenx_admin', FILENAME_ZENX_ADMIN_SKIN, '', 'post'); ?>
  <div class="form-group">
    <label><input type="checkbox" name="enabled" value="1" <?php echo $prefs['enabled'] ? 'checked' : ''; ?>> Skin on</label>
    &nbsp;&nbsp;
    <label><input type="checkbox" name="cards" value="1" <?php echo $prefs['cards'] ? 'checked' : ''; ?>> Dashboard cards on admin home</label>
    &nbsp;&nbsp;
    <label><input type="checkbox" name="stock_widgets" value="1" <?php echo !empty($prefs['stock_widgets']) ? 'checked' : ''; ?>> Chart / orders-by-status / recent-orders panels (zenX styled)</label>
    <p class="help-block">Uncheck for a clean dashboard with just the zenX cards and recent orders list. The stock colored KPI bars stay hidden either way while cards are on - the cards already show those numbers.</p>
  </div>
  <div class="form-group">
    <label>Dashboard widgets</label><br>
    <label><input type="checkbox" name="panels" value="1" <?php echo !empty($prefs['panels']) ? 'checked' : ''; ?>> Extra panels in the blank middle of the dashboard</label><br>
    <?php
      $widgetLabels = ['tax' => 'Sales tax to set aside', 'house_credit' => 'House credit balances',
          'low_stock' => 'Low stock list', 'recent_customers' => 'Recent customers',
          'quick_links' => 'Quick links'];
      foreach ($widgetLabels as $key => $label): ?>
      <label style="margin-right:16px;"><input type="checkbox" name="widgets[<?php echo $key; ?>]" value="1" <?php echo !empty($prefs['widgets'][$key]) ? 'checked' : ''; ?>> <?php echo $label; ?></label>
    <?php endforeach; ?>
    <p class="help-block">Pick which widgets show. The extra panels show on the admin home whether or not the dashboard cards above are on. House credit only appears if that plugin is installed; tax transfers show when Zen Books is installed. Saved for your login only.</p>
    <label>Widget style</label><br>
    <?php foreach (['cards' => 'Cards', 'list' => 'List', 'compact' => 'Compact'] as $key => $label): ?>
      <label style="margin-right:16px;"><input type="radio" name="panel_style" value="<?php echo $key; ?>" <?php echo ($prefs['panel_style'] ?? 'cards') === $key ? 'checked' : ''; ?>> <?php echo $label; ?></label>
    <?php endforeach; ?>
  </div>
  <div class="form-group">
    <label>Menu position</label><br>
    <?php foreach (['left' => 'Left sidebar', 'right' => 'Right sidebar', 'top' => 'Top bar', 'bottom' => 'Bottom bar'] as $key => $label): ?>
      <label style="margin-right:16px;"><input type="radio" name="menu_position" value="<?php echo $key; ?>" <?php echo ($prefs['menu_position'] ?? 'left') === $key ? 'checked' : ''; ?>> <?php echo $label; ?></label>
    <?php endforeach; ?>
    <p class="help-block">Where the main menu sits, for your login only. On phones/tablets it becomes a slide-in menu from the side.</p>
  </div>
  <div class="form-group">
    <label>Header / topbar style</label><br>
    <?php
      $topbarStyles = [
        'gradient' => 'background:linear-gradient(90deg,#1b3a5c,#2f80ed);color:#fff;',
        'solid' => 'background:#1b3a5c;color:#fff;',
        'glass' => 'background:rgba(255,255,255,.72);color:#223;box-shadow:inset 0 0 0 1px #dbe4ef;',
        'minimal' => 'background:#fff;color:#223;box-shadow:inset 0 -2px 0 #e1e8f0;',
        'dark' => 'background:#11161d;color:#fff;box-shadow:inset 0 -2px 0 #2f80ed;',
      ];
      foreach (ZenxAdminSkinManager::topbarStyles() as $key => $label): ?>
      <label style="display:inline-block;margin:0 14px 10px 0;text-align:center;cursor:pointer;">
        <span style="display:flex;align-items:center;padding:0 10px;width:110px;height:34px;border-radius:8px;overflow:hidden;border:2px solid <?php echo ($prefs['topbar_style'] ?? 'gradient') === $key ? '#000' : '#ccc'; ?>;font-size:12px;font-weight:700;<?php echo $topbarStyles[$key]; ?>">Store name</span>
        <input type="radio" name="topbar_style" value="<?php echo $key; ?>" <?php echo ($prefs['topbar_style'] ?? 'gradient') === $key ? 'checked' : ''; ?>>
        <?php echo $label; ?>
      </label>
    <?php endforeach; ?>
    <p class="help-block">The header bar across the top, in your theme colors, for your login only. Glass and Minimal use dark text in light mode; Dark stays dark even in light mode.</p>
  </div>
  <div class="form-group">
    <label>Login screen background</label><br>
    <?php
      $loginBgStyles = [
        'splash' => 'background:linear-gradient(145deg,#0d2138,#1b3a5c 55%,#2f80ed);color:rgba(255,255,255,.75);',
        'gradient' => 'background:linear-gradient(145deg,#0d2138,#1b3a5c 55%,#2f80ed);color:transparent;',
        'plain' => 'background:#eef2f7;color:transparent;',
        'dark' => 'background:linear-gradient(145deg,#05080d,#101a26);color:transparent;',
      ];
      foreach (ZenxAdminSkinManager::loginBackgrounds() as $key => $label): ?>
      <label style="display:inline-block;margin:0 14px 10px 0;text-align:center;cursor:pointer;">
        <span style="display:flex;align-items:flex-end;justify-content:flex-end;width:96px;height:56px;padding:2px 6px;border-radius:8px;overflow:hidden;border:2px solid <?php echo $prefs['login_background'] === $key ? '#000' : '#ccc'; ?>;font-size:20px;font-weight:900;letter-spacing:-1px;<?php echo $loginBgStyles[$key]; ?>">zenX</span>
        <input type="radio" name="login_background" value="<?php echo $key; ?>" <?php echo $prefs['login_background'] === $key ? 'checked' : ''; ?>>
        <?php echo $label; ?>
      </label>
    <?php endforeach; ?>
    <p class="help-block">The sign-in screen background. This one is for <strong>everybody</strong> - nobody is signed in yet when it shows, so it can't be per-login. Everything else on this page is yours only.</p>
  </div>
  <div class="form-group">
    <label>Theme</label><br>
    <?php foreach ($presets as $key => $preset): ?>
      <label style="display:inline-block;margin:0 14px 10px 0;text-align:center;cursor:pointer;">
        <span style="display:block;width:64px;height:40px;border-radius:8px;border:2px solid <?php echo $prefs['preset'] === $key ? '#000' : '#ccc'; ?>;background:linear-gradient(135deg,<?php echo $preset['primary']; ?> 55%,<?php echo $preset['accent']; ?> 55%);"></span>
        <input type="radio" name="preset" value="<?php echo $key; ?>" <?php echo $prefs['preset'] === $key ? 'checked' : ''; ?>>
        <?php echo $preset['label']; ?>
      </label>
    <?php endforeach; ?>
  </div>
  <div class="form-group">
    <label>Custom primary <input type="color" name="primary" value="<?php echo htmlspecialchars($prefs['primary'], ENT_QUOTES); ?>"></label>
    &nbsp;&nbsp;
    <label>Custom accent <input type="color" name="accent" value="<?php echo htmlspecialchars($prefs['accent'], ENT_QUOTES); ?>"></label>
    <p class="help-block">Custom colors are used when the <strong>Custom</strong> theme is picked.</p>
  </div>
  <div class="form-group">
    <label>Mode</label><br>
    <label><input type="radio" name="mode" value="light" <?php echo $prefs['mode'] === 'light' ? 'checked' : ''; ?>> Light</label>
    &nbsp;&nbsp;
    <label><input type="radio" name="mode" value="dark" <?php echo $prefs['mode'] === 'dark' ? 'checked' : ''; ?>> Dark</label>
  </div>
  <button type="submit" name="zenx_admin_save" value="1" class="btn btn-primary">Save my settings</button>
  </form>
</div>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
