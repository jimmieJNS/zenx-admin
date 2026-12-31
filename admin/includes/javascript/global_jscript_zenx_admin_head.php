<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/**
 * zenX Admin head injection - kills the flash of stock admin.
 *
 * Zen Cart's admin_html_head.php requires every plugin file matching
 * admin/includes/javascript/global_jscript_*.php inside <head>, before
 * the page body is parsed or painted. (Legacy pages that only include
 * header.php get it at the start of <body> instead - still early.)
 *
 * When the skin is enabled for this admin this outputs, in the head:
 *   - the per-admin --zenx-primary / --zenx-accent variables, plus
 *     --zenx-listing-icon / --zenx-listing-icon-text (the shop-wide
 *     active listing-icon colour setting, defaulting to the accent),
 *   - a script that puts the skin classes on <html> immediately and on
 *     <body> the moment it exists (MutationObserver), so the already
 *     loaded stylesheet applies from the first paint, and
 *   - a page-change rule so the previous page stays on screen until
 *     the next one is completely built, then swaps in one step:
 *     the browser holds rendering until the footer observer prints
 *     #zenx-ready (link rel="expect"), and an un-animated cross-page
 *     view transition keeps the old page visible meanwhile. No
 *     loading screen.
 *
 * Browsers without rel="expect" (and legacy pages that load this in
 * the body) fall back to html.zenx-pending, which hides the body on a
 * plain background until the footer has finished. It can never get
 * stuck: DOMContentLoaded reveals once the layout is finished, with
 * a 1.5s poll and a 12s hard limit behind it.
 *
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
if (!defined('IS_ADMIN_FLAG')) {
    return;
}
// Every admin page takes part in the page-change transition, including
// sign-in and skin-off pages: a transition into a page that has not
// opted in is aborted with a console error.
$zenxOptIn = '<style>@view-transition{navigation:auto;}::view-transition-group(*),::view-transition-old(*),'
    . '::view-transition-new(*){animation:none !important;}</style>' . "\n";
if (empty($_SESSION['admin_id'])) {
    echo $zenxOptIn;
    return;
}
$zenxManager = dirname(__DIR__) . '/classes/ZenxAdminSkinManager.php';
if (!file_exists($zenxManager)) {
    return;
}
require_once $zenxManager;
$zenxPrefs = ZenxAdminSkinManager::getPrefs((int)$_SESSION['admin_id']);
if (empty($zenxPrefs['enabled'])) {
    echo $zenxOptIn;
    return;
}
$zenxPrimary = ZenxAdminSkinManager::cleanColor($zenxPrefs['primary'], '#1b3a5c');
$zenxAccent = ZenxAdminSkinManager::cleanColor($zenxPrefs['accent'], '#2f80ed');
$zenxListingIcon = ZenxAdminSkinManager::listingIconColor($zenxAccent);
$zenxListingIconText = ZenxAdminSkinManager::contrastText($zenxListingIcon);
$zenxHeading = preg_match('/^#[0-9a-f]{6}$/', (string)($zenxPrefs['heading_color'] ?? ''))
    ? $zenxPrefs['heading_color'] : $zenxPrimary;
$zenxHeadingText = ZenxAdminSkinManager::contrastText($zenxHeading);
$zenxDark = ($zenxPrefs['mode'] ?? '') === 'dark';
$zenxBg = $zenxDark ? '#14181f' : '#f4f6f9';
$zenxMenuPos = in_array($zenxPrefs['menu_position'] ?? '', ['left','right','top','bottom'], true)
    ? $zenxPrefs['menu_position'] : 'left';
$zenxClasses = ZenxAdminSkinManager::bodyClasses($zenxPrefs, is_string($_GET['cmd'] ?? null) ? $_GET['cmd'] : '');
?>
<style id="zenx-early-style">:root{<?php echo ZenxAdminSkinManager::readableVars($zenxPrimary, $zenxAccent, $zenxHeading); ?>--zenx-accent:<?php echo $zenxAccent; ?>;--zenx-listing-icon:<?php echo $zenxListingIcon; ?>;--zenx-listing-icon-text:<?php echo $zenxListingIconText; ?>;--zenx-heading:<?php echo $zenxHeading; ?>;--zenx-heading-text:<?php echo $zenxHeadingText; ?>;}
html.zenx-pending{background:<?php echo $zenxBg; ?>;}
html.zenx-pending body{visibility:hidden !important;}
@view-transition{navigation:auto;}
::view-transition-group(*),::view-transition-old(*),::view-transition-new(*){animation:none !important;}</style>
<link rel="expect" href="#zenx-ready" blocking="render">
<script id="zenx-early-script">(function(){
  var classes=<?php echo json_encode($zenxClasses, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
  var root=document.documentElement;
  // Going to a page without the skin (skin off, sign-out) cancels the
  // transition; that is expected, so it must not log a script error.
  ['pageswap','pagereveal'].forEach(function(n){window.addEventListener(n,function(e){
    var t=e.viewTransition;
    if(t){[t.ready,t.finished,t.updateCallbackDone].forEach(function(q){if(q&&q.catch)q.catch(function(){});});}
  });});
  var test=document.createElement('link').relList;
  // Holding the render only works from <head>.
  var holds=!document.body&&!!(test&&test.supports&&test.supports('expect'));
  if(!holds)root.classList.add('zenx-pending');
  // Stock Zen Cart 2.x menu has no .main-tier class (newer releases do).
  function menu(){
    var n=document.querySelector('nav.main-tier');
    if(n)return n;
    var c=document.querySelector('.navbar-adm1-collapse');
    n=c&&c.closest('nav');
    if(n)n.classList.add('main-tier');
    return n;
  }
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
    if(menu()){
      document.body.classList.add('zenx-layout');
    }
    return true;
  }
  if(!applyBody()&&window.MutationObserver){
    var mo=new MutationObserver(function(){
      if(applyBody()&&menu())mo.disconnect();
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
      !menu();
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
<script>(function(){
  // The round menu button and Help / Map bubble sit in a bottom corner.
  // Move them up when a pinned save button is in the same spot.
  var targets='a.btn,button.btn,input.btn,.save-button button,.save-button input,.floatButton button,.floatButton input,.floatButton a,.zenx-save-bar,.zas-savebar';
  var queued=false;
  function clear(el,taken){
    el.style.removeProperty('bottom');
    if(!el.offsetHeight)return;
    for(var pass=0;pass<6;pass++){
      var r=el.getBoundingClientRect(),top=null;
      taken.forEach(function(q){
        if(q.width&&q.height&&r.left<q.right&&r.right>q.left&&r.top<q.bottom&&r.bottom>q.top){
          top=top===null?q.top:Math.min(top,q.top);
        }
      });
      if(top===null||top<r.height+60)break;
      el.style.setProperty('bottom',(window.innerHeight-top+8)+'px','important');
    }
    taken.push(el.getBoundingClientRect());
  }
  function place(){
    queued=false;
    var taken=[].map.call(document.querySelectorAll(targets),function(e){return e.getBoundingClientRect();});
    ['zenx-menu-btn','zenx-help-bubble'].forEach(function(id){
      var el=document.getElementById(id);
      if(el&&!el.style.top)clear(el,taken); // leave a dragged bubble where it was put
    });
  }
  function soon(){if(!queued){queued=true;window.requestAnimationFrame(place);}}
  window.addEventListener('load',function(){soon();setTimeout(soon,600);});
  window.addEventListener('resize',soon);
  window.addEventListener('scroll',soon,{passive:true});
})();</script>
<?php
unset($zenxManager, $zenxPrefs, $zenxPrimary, $zenxAccent, $zenxListingIcon, $zenxListingIconText, $zenxHeading, $zenxHeadingText, $zenxDark, $zenxBg, $zenxMenuPos, $zenxClasses);
