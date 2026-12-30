<?php
if (!defined('IS_ADMIN_FLAG') && !is_file('includes/application_top.php')) { die('Illegal Access'); }
/**
 * zenX Admin Help / Map: where is everything?
 * Lists every registered admin page the signed-in admin may open,
 * grouped by menu, with a filter box. Permission-filtered in
 * ZenxAdminSkinManager::adminSearchIndex() - a page this admin
 * cannot open never appears here.
 * @license GNU General Public License v2.0
 */
require 'includes/application_top.php';
require_once __DIR__ . '/includes/classes/ZenxAdminSkinManager.php';

$zenxSettings = ZenxAdminSkinManager::searchSettings();
$zenxIndex = ZenxAdminSkinManager::adminSearchIndex();
// Group by the menu part of "where" (text before the first >).
$zenxGroups = [];
foreach ($zenxIndex as $zenxEntry) {
    $zenxParts = explode(' > ', (string)$zenxEntry['where'], 2);
    $zenxGroup = $zenxParts[0] !== '' ? $zenxParts[0] : 'Admin';
    $zenxGroups[$zenxGroup][] = $zenxEntry;
}
ksort($zenxGroups);
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
<style>
.zenx-map{max-width:1400px;padding:18px 22px 60px;color:#1c2733}
.zenx-map h1{color:var(--zenx-primary,#1b3a5c);font-weight:700;margin-top:0}
body.zenx-admin-skin.zenx-dark .zenx-map{color:#e2e8f0}
body.zenx-admin-skin.zenx-dark .zenx-map h1{color:#fff}
.zenx-map .zm-sub{opacity:.8;max-width:980px}
.zenx-map .zm-filter{width:min(520px,100%);padding:11px 16px;border-radius:999px;border:2px solid #2b6cb0;font-size:16px;background:#fff;color:#1c2733}
body.zenx-admin-skin.zenx-dark .zenx-map .zm-filter{background:#232b36;color:#e2e8f0;border-color:#8fc1f0}
.zenx-map .zm-group{border:1px solid #dbe3ec;border-radius:12px;margin:16px 0;background:#fff;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.06)}
body.zenx-admin-skin.zenx-dark .zenx-map .zm-group{background:#1e242e;border-color:#39434f}
.zenx-map .zm-group h2{margin:0;padding:14px 18px;font-size:18px;background:#eef4fb}
body.zenx-admin-skin.zenx-dark .zenx-map .zm-group h2{background:#27313f}
.zenx-map table{width:100%;border-collapse:collapse}
.zenx-map td{padding:9px 18px;border-top:1px solid #e6edf4;vertical-align:top}
body.zenx-admin-skin.zenx-dark .zenx-map td{border-top-color:#333c48}
.zenx-map td.zm-where{opacity:.75;font-size:13px}
.zenx-map td.zm-url{opacity:.6;font-size:12px;font-family:monospace;word-break:break-all}
.zenx-map a{font-weight:700}
@media print{.zenx-map .zm-filter{display:none}.zenx-map{padding:0}}
@media(max-width:760px){.zenx-map{padding:14px 12px 60px}.zenx-map td{padding:8px 10px}}
</style>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid zenx-map">
  <h1>Admin Help / Map</h1>
  <p class="zm-sub">Where is everything? Every admin page and tab <strong>your login may open</strong>,
     grouped by menu. Type plain words to filter &mdash; try <em>box</em>, <em>expiry</em>,
     <em>check</em>, <em>fraud</em>, <em>sample</em>, <em>banner</em> or <em>store rules</em>.
     The same search sits in the top header on every admin page (Ctrl+K).
     This page prints cleanly if you want a paper copy.</p>
  <?php if (empty($zenxSettings['map_enabled'])) { ?>
    <div class="alert alert-warning">The Help/Map page is switched off in
      Tools &gt; zenX Admin &gt; Search &amp; Map. A superuser can turn it back on there.</div>
  <?php } ?>
  <p><input type="search" class="zm-filter" id="zenxMapFilter"
     placeholder="Filter pages &amp; settings..." aria-label="Filter admin pages"></p>
  <p id="zenxMapCount"><?php echo count($zenxIndex); ?> pages &amp; tabs listed for your login.</p>
  <?php foreach ($zenxGroups as $zenxGroup => $zenxEntries) { ?>
    <section class="zm-group" data-zm-group>
      <h2><?php echo htmlspecialchars($zenxGroup, ENT_QUOTES, 'UTF-8'); ?></h2>
      <table>
        <?php foreach ($zenxEntries as $zenxEntry) { ?>
          <tr data-zm-row data-zm-text="<?php echo htmlspecialchars(strtolower($zenxEntry['label'] . ' ' . $zenxEntry['where'] . ' ' . $zenxEntry['keywords']), ENT_QUOTES, 'UTF-8'); ?>">
            <td><a href="<?php echo htmlspecialchars($zenxEntry['url'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($zenxEntry['label'], ENT_QUOTES, 'UTF-8'); ?></a></td>
            <td class="zm-where"><?php echo htmlspecialchars($zenxEntry['where'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td class="zm-url"><?php echo htmlspecialchars($zenxEntry['url'], ENT_QUOTES, 'UTF-8'); ?></td>
          </tr>
        <?php } ?>
      </table>
    </section>
  <?php } ?>
</div>
<script>
(function(){
  var input=document.getElementById('zenxMapFilter');
  var count=document.getElementById('zenxMapCount');
  if(!input)return;
  input.addEventListener('input',function(){
    var words=input.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
    var shown=0;
    document.querySelectorAll('[data-zm-group]').forEach(function(group){
      var any=false;
      group.querySelectorAll('[data-zm-row]').forEach(function(row){
        var text=row.getAttribute('data-zm-text')||'';
        var ok=words.every(function(w){return text.indexOf(w)!==-1;});
        row.style.display=ok?'':'none';
        if(ok){any=true;shown++;}
      });
      group.style.display=any?'':'none';
    });
    if(count)count.textContent=shown+' pages & tabs match.';
  });
})();
</script>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
