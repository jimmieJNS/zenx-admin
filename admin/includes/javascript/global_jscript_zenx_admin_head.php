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
 * zenx-pending when it is done. DOMContentLoaded only reveals if
 * the layout is already finished (or the page has no menu to move,
 * e.g. popups/print sheets); a slow page that is still streaming
 * (category_product_listing) stays covered - the old unconditional
 * DOMContentLoaded + 2s reveals fired mid-load and showed the
 * stock top menu. Hard fallback is 12s.
 * Skin off / not signed in: this file outputs nothing and the stock
 * admin is restored - except for the guarded Zen Books header pill
 * the footer observer injects when the Zen Books plugin is
 * installed and the signed-in admin may open it (check_page); it
 * shows even with the skin off. Uninstalling zenX Admin removes
 * the pill and everything else, including saved preferences
 * (see README).
 *
 * @license GNU General Public License v2.0
 */
if (!defined('IS_ADMIN_FLAG') || empty($_SESSION['admin_id'])) {
    return;
}
$zenxManager = dirname(__DIR__) . '/classes/ZenxAdminSkinManager.php';
if (!file_exists($zenxManager)) {
    return;
}
require_once $zenxManager;
$zenxPrefs = ZenxAdminSkinManager::getPrefs((int)$_SESSION['admin_id']);
if (empty($zenxPrefs['enabled'])) {
    return;
}
$zenxPrimary = ZenxAdminSkinManager::cleanColor($zenxPrefs['primary'], '#1b3a5c');
$zenxAccent = ZenxAdminSkinManager::cleanColor($zenxPrefs['accent'], '#2f80ed');
$zenxDark = ($zenxPrefs['mode'] ?? '') === 'dark';
$zenxBg = $zenxDark ? '#14181f' : '#f4f6f9';
$zenxMenuPos = in_array($zenxPrefs['menu_position'] ?? '', ['left','right','top','bottom'], true)
    ? $zenxPrefs['menu_position'] : 'left';
$zenxClasses = ZenxAdminSkinManager::bodyClasses($zenxPrefs, is_string($_GET['cmd'] ?? null) ? $_GET['cmd'] : '');
?>
<style id="zenx-early-style">:root{--zenx-primary:<?php echo $zenxPrimary; ?>;--zenx-accent:<?php echo $zenxAccent; ?>;}
html.zenx-pending{background:<?php echo $zenxBg; ?>;}
html.zenx-pending body{visibility:hidden !important;opacity:0 !important;}
html.zenx-pending::after{content:"zenX";position:fixed;inset:0;z-index:2147483647;
display:flex;align-items:center;justify-content:center;pointer-events:none;
background:<?php echo $zenxBg; ?>;color:<?php echo $zenxPrimary; ?>;
font:800 18vw/1 system-ui,sans-serif;letter-spacing:-.04em;opacity:.14;}
<?php if ($zenxMenuPos === 'left' || $zenxMenuPos === 'right') { ?>
@media (min-width:992px){
html.zenx-pending,html.zenx-pending::after{background:linear-gradient(90deg,<?php echo $zenxMenuPos === 'left'
    ? $zenxPrimary . ' 0 248px,' . $zenxBg . ' 248px'
    : $zenxBg . ' 0 calc(100% - 248px),' . $zenxPrimary . ' calc(100% - 248px)'; ?>);}
html.zenx-pending.zenx-collapsed,html.zenx-pending.zenx-collapsed::after{background:linear-gradient(90deg,<?php echo $zenxMenuPos === 'left'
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
  // layout is finished. DOMContentLoaded must NOT reveal blindly:
  // on a slow streaming page it (and the old 2s timer) fired before
  // the footer layout ran, flashing the stock top menu. Reveal at
  // DOMContentLoaded only if the sidebar exists or there is no menu
  // to move; otherwise poll briefly for the footer to finish.
  // Hard 12s fallback guarantees the page can never stay hidden.
  function reveal(){root.classList.remove('zenx-pending');}
  function layoutReady(){
    return !!document.getElementById('zenx-sidebar')||
      !document.querySelector('nav.main-tier');
  }
  document.addEventListener('DOMContentLoaded',function(){
    applyBody();
    if(layoutReady()){reveal();return;}
    var waited=0;
    var poll=setInterval(function(){
      waited+=50;
      if(layoutReady()||waited>=1500){clearInterval(poll);reveal();}
    },50);
  });
  setTimeout(reveal,12000);
})();</script>
<?php if ($zenxDark) { ?>
<script id="zenx-editor-dark-script">(function(){
  // TinyMCE edits inside an iframe: parent-page CSS cannot reach its
  // body, so inject a dark content style into each editor iframe as
  // it appears (CKEditor is styled by the skin stylesheet). Editing
  // surface only - saved HTML is untouched.
  var css='html{background:#1e242e!important}'
    +'body{background:#1e242e!important;color:#e8eef6!important;caret-color:#e8eef6!important}'
    +'h1,h2,h3,h4,h5,h6,p,li,td,th,blockquote,span,strong,em,div,dt,dd,figcaption{color:#e8eef6!important}'
    +'a{color:#8ec5ff!important}'
    +'table td,table th{border-color:#3a4452!important;background:transparent!important}'
    +'blockquote{border-left-color:#3a4452!important;background:#232b36!important}'
    +'code,pre{background:#14181f!important;color:#e8eef6!important}'
    +'hr{background:#3a4452!important;border-color:#3a4452!important}'
    +'::selection{background:rgba(94,168,255,.4)}'
    +'.mce-content-body[data-mce-placeholder]:not(.mce-visualblocks)::before{color:#93a5b8!important}';
  function paint(frame){
    try{
      var doc=frame.contentDocument;
      if(!doc||!doc.head||doc.getElementById('zenx-editor-dark'))return;
      var style=doc.createElement('style');
      style.id='zenx-editor-dark';
      style.textContent=css;
      doc.head.appendChild(style);
    }catch(e){}
  }
  function scan(){
    var frames=document.querySelectorAll('.tox-edit-area__iframe,.tox-tinymce iframe');
    for(var i=0;i<frames.length;i++)paint(frames[i]);
  }
  document.addEventListener('DOMContentLoaded',function(){
    scan();
    if(window.MutationObserver){
      new MutationObserver(scan).observe(document.body,{childList:true,subtree:true});
    }
    // Editors can initialise after DOMContentLoaded (CDN load).
    var tries=0;
    var timer=setInterval(function(){scan();if(++tries>=40)clearInterval(timer);},500);
  });
})();</script>
<?php } ?>
<?php
unset($zenxManager, $zenxPrefs, $zenxPrimary, $zenxAccent, $zenxDark, $zenxBg, $zenxMenuPos, $zenxClasses);
