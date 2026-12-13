<?php
/**
 * zenX Admin head injection - kills the flash of stock admin.
 *
 * Zen Cart's admin_html_head.php requires every plugin file matching
 * admin/includes/javascript/global_jscript_*.php inside <head>, before
 * the page body is parsed or painted. (Legacy pages that only include
 * header.php get it at the start of <body> instead - still early.)
 *
 * When the skin is enabled for this admin this outputs, in the head:
 *   - the per-admin --zenx-primary / --zenx-accent variables,
 *   - a script that puts the skin classes on <html> immediately and on
 *     <body> the moment it exists (MutationObserver), so the already
 *     loaded stylesheet applies from the first paint, and
 *   - html.zenx-pending, which keeps the (still stock-layout) body
 *     hidden behind a zenX-colored background until the footer
 *     observer has moved the menu into the sidebar and finished the
 *     layout, then reveals the finished page in one go.
 *
 * Reveal can never get stuck: the footer observer removes
 * zenx-pending when it is done, and this script also removes it on
 * DOMContentLoaded and after a hard 2s timeout, whichever comes first.
 * Skin off / not signed in: outputs nothing, stock admin untouched.
 *
 * @license GNU General Public License v2.0
 */
if (!defined('IS_ADMIN_FLAG') || empty($_SESSION['admin_id'])) {
    return;
}
$zenxManager = dirname(__DIR__) . '/classes/JnsAdminSkinManager.php';
if (!file_exists($zenxManager)) {
    return;
}
require_once $zenxManager;
$zenxPrefs = JnsAdminSkinManager::getPrefs((int)$_SESSION['admin_id']);
if (empty($zenxPrefs['enabled'])) {
    return;
}
$zenxPrimary = JnsAdminSkinManager::cleanColor($zenxPrefs['primary'], '#1b3a5c');
$zenxAccent = JnsAdminSkinManager::cleanColor($zenxPrefs['accent'], '#2f80ed');
$zenxDark = ($zenxPrefs['mode'] ?? '') === 'dark';
$zenxBg = $zenxDark ? '#14181f' : '#f4f6f9';
$zenxMenuPos = in_array($zenxPrefs['menu_position'] ?? '', ['left','right','top','bottom'], true)
    ? $zenxPrefs['menu_position'] : 'left';
$zenxClasses = JnsAdminSkinManager::bodyClasses($zenxPrefs, (string)($_GET['cmd'] ?? ''));
?>
<style id="zenx-early-style">:root{--zenx-primary:<?php echo $zenxPrimary; ?>;--zenx-accent:<?php echo $zenxAccent; ?>;}
html.zenx-pending{background:<?php echo $zenxBg; ?>;}
html.zenx-pending body{visibility:hidden !important;}
<?php if ($zenxMenuPos === 'left' || $zenxMenuPos === 'right') { ?>
@media (min-width:992px){
html.zenx-pending{background:linear-gradient(90deg,<?php echo $zenxMenuPos === 'left'
    ? $zenxPrimary . ' 0 248px,' . $zenxBg . ' 248px'
    : $zenxBg . ' 0 calc(100% - 248px),' . $zenxPrimary . ' calc(100% - 248px)'; ?>);}
html.zenx-pending.zenx-collapsed{background:linear-gradient(90deg,<?php echo $zenxMenuPos === 'left'
    ? $zenxPrimary . ' 0 64px,' . $zenxBg . ' 64px'
    : $zenxBg . ' 0 calc(100% - 64px),' . $zenxPrimary . ' calc(100% - 64px)'; ?>);}
}
<?php } ?></style>
<script id="zenx-early-script">(function(){
  var classes=<?php echo json_encode($zenxClasses); ?>;
  var root=document.documentElement;
  root.classList.add('zenx-pending');
  classes.forEach(function(c){root.classList.add(c);});
  var collapsed=false;
  try{collapsed=localStorage.getItem('zenx-collapsed')==='1';}catch(e){}
  if(collapsed)root.classList.add('zenx-collapsed');
  function applyBody(){
    if(!document.body)return false;
    classes.forEach(function(c){document.body.classList.add(c);});
    if(collapsed)document.body.classList.add('zenx-collapsed');
    // Offset for the sidebar as soon as the stock menu exists, so the
    // footer move into #zenx-sidebar causes no layout shift. Pages
    // without the menu (popups, print sheets) never get the offset.
    if(document.querySelector('nav.main-tier')){
      document.body.classList.add('zenx-layout');
    }
    return true;
  }
  if(!applyBody()&&window.MutationObserver){
    var mo=new MutationObserver(function(){
      if(applyBody()&&document.querySelector('nav.main-tier'))mo.disconnect();
    });
    mo.observe(root,{childList:true,subtree:true});
    document.addEventListener('DOMContentLoaded',function(){mo.disconnect();applyBody();});
  }
  // Reveal fallbacks: the footer observer reveals as soon as the
  // layout is finished; these guarantee the page can never stay
  // hidden if a page has no footer or a script fails.
  function reveal(){root.classList.remove('zenx-pending');}
  document.addEventListener('DOMContentLoaded',reveal);
  setTimeout(reveal,2000);
})();</script>
<?php
unset($zenxManager, $zenxPrefs, $zenxPrimary, $zenxAccent, $zenxDark, $zenxBg, $zenxMenuPos, $zenxClasses);
