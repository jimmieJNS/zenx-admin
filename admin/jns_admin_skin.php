<?php
/**
 * zenX Admin settings: per-admin colors / mode / cards.
 * @license GNU General Public License v2.0
 */
require 'includes/application_top.php';
require_once __DIR__ . '/includes/classes/JnsAdminSkinManager.php';

$adminId = (int)($_SESSION['admin_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['zenx_admin_save'])) {
    JnsAdminSkinManager::savePrefs($adminId, [
        'enabled' => !empty($_POST['enabled']),
        'preset' => $_POST['preset'] ?? 'navy',
        'primary' => $_POST['primary'] ?? '',
        'accent' => $_POST['accent'] ?? '',
        'mode' => $_POST['mode'] ?? 'light',
        'cards' => !empty($_POST['cards']),
        'stock_widgets' => !empty($_POST['stock_widgets']),
        'panels' => !empty($_POST['panels']),
        'panel_style' => $_POST['panel_style'] ?? 'cards',
        'widgets' => is_array($_POST['widgets'] ?? null) ? $_POST['widgets'] : [],
        'menu_position' => $_POST['menu_position'] ?? 'left',
    ]);
    $messageStack->add_session('zenX Admin settings saved for your login.', 'success');
    zen_redirect(zen_href_link(FILENAME_JNS_ADMIN_SKIN));
}
$prefs = JnsAdminSkinManager::getPrefs($adminId);
$presets = JnsAdminSkinManager::presets();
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
     every admin can have their own. Turn the skin off and the stock admin is back exactly as it was.</p>
  <?php echo zen_draw_form('zenx_admin', FILENAME_JNS_ADMIN_SKIN, '', 'post'); ?>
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
    <p class="help-block">Pick which widgets show. House credit only appears if that plugin is installed; tax transfers show when Zen Books is installed. Saved for your login only.</p>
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
