<?php
/**
 * zenX Admin observer: layout (sidebar move), dashboard cards/panels
 * and page polish at NOTIFY_ADMIN_FOOTER_END, then reveals the page.
 * The skin itself is applied before first paint by the head injection
 * (admin/includes/javascript/global_jscript_zenx_admin_head.php, which
 * Zen Cart loads in <head>), so there is no flash of stock admin; the
 * class/variable output below is the fallback for pages that never
 * load the head file. The stylesheet is auto-loaded in the head by
 * Zen Cart (admin/includes/css/global_stylesheet_zenx_admin_20261220a.css)
 * and is fully scoped under body.zenx-admin-skin, so turning the
 * skin off restores the stock admin - with one exception: the
 * guarded Zen Books header pill below, shown only when the Zen
 * Books plugin is installed and this signed-in admin's profile may
 * open it (check_page), even with the skin off. Uninstalling zenX
 * Admin removes the pill and everything else, including saved
 * preferences (see README, Uninstall).
 * @license GNU General Public License v2.0
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
class zcObserverZenxAdminSkin extends base
{
    /**
     * Favorites (v1.0.19, skin-off fix v1.0.20): pinned-links
     * section at the top of the admin menu, per admin login.
     * Shown with the skin on (sidebar) and off (stock menu) -
     * changing the skin never hides or clears favorites.
     */
    private function favoritesMenu(array $prefs): void
    {
        // Favorites: a pinned-links section at the top of
        // the admin menu, per admin login. Star buttons beside every
        // submenu link pin/unpin it (POST to the hidden favorites
        // endpoint, security-token checked); the Favorites flyout
        // lists the pinned links. Links are captured from the stock
        // menu DOM, so permissions are exactly the menu's own - a
        // page this admin cannot open never appears to pin.
        $zenxFavConfig = [
            'favorites' => $prefs['favorites'] ?? [],
            'endpoint' => defined('FILENAME_ZENX_ADMIN_FAVORITES')
                ? html_entity_decode(zen_href_link(FILENAME_ZENX_ADMIN_FAVORITES), ENT_QUOTES)
                : 'index.php?cmd=zenx_admin_favorites',
            // Manage link only for admins whose profile may open
            // the settings page (v1.0.41); stars still work for all.
            'manageUrl' => ZenxAdminSkinManager::canViewAdminPageConstant('FILENAME_ZENX_ADMIN_SKIN')
                ? ((defined('FILENAME_ZENX_ADMIN_SKIN')
                    ? html_entity_decode(zen_href_link(FILENAME_ZENX_ADMIN_SKIN), ENT_QUOTES)
                    : 'index.php?cmd=zenx_admin_skin') . '#favorites')
                : '',
            'token' => (string)($_SESSION['securityToken'] ?? ''),
        ];
        echo '<script>window.__zenxFavConfig=' . json_encode($zenxFavConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>' . "\n";
        echo <<<'JS'
<script>(function(){
  var cfg=window.__zenxFavConfig||{};
  var side=document.getElementById('zenx-sidebar')||document.querySelector('nav.main-tier');
  if(!side||document.getElementById('zenx-favorites-li'))return;
  var inSidebar=side.id==='zenx-sidebar';
  var navList=side.querySelector('.navbar-nav');
  if(!navList)return;
  var favorites=Array.isArray(cfg.favorites)?cfg.favorites.slice():[];
  function cleanText(el){return (el?el.textContent:'').replace(/\s+/g,' ').trim();}
  function normHref(a){
    var href=a.getAttribute('href')||'';
    if(!href||href.charAt(0)==='#'||/^javascript:/i.test(href))return '';
    try{
      var u=new URL(a.href,window.location.href);
      if(u.origin!==window.location.origin)return '';
      var seg=u.pathname.split('/').filter(Boolean);
      href=(seg.length?seg[seg.length-1]:'index.php')+u.search;
    }catch(e){}
    href=href.replace(/([?&])(zenAdminID|securityToken)=[^&]*/g,'$1')
             .replace(/\?&/g,'?').replace(/&&+/g,'&').replace(/[?&]$/,'');
    return href;
  }
  function isPinned(href){return favorites.some(function(f){return f.href===href;});}
  // Favorites section, first in the menu.
  var li=document.createElement('li');
  li.className='dropdown zenx-favorites-li';li.id='zenx-favorites-li';
  li.innerHTML='<a href="#" class="dropdown-toggle" role="button" aria-haspopup="true" aria-expanded="false">Favorites <span class="zenx-fav-count"></span> <span class="caret"></span></a><ul class="dropdown-menu"></ul>';
  navList.insertBefore(li,navList.firstChild);
  var menu=li.querySelector('.dropdown-menu');
  var toggle=li.querySelector('a.dropdown-toggle');
  function render(){
    var count=li.querySelector('.zenx-fav-count');
    count.textContent=favorites.length?String(favorites.length):'';
    count.style.display=favorites.length?'':'none';
    menu.classList.toggle('zenx-flyout-wide',favorites.length>16);
    menu.innerHTML='';
    var head=document.createElement('li');
    head.className='zenx-flyout-title';head.textContent='Favorites';
    menu.appendChild(head);
    if(!favorites.length){
      var empty=document.createElement('li');
      empty.className='zenx-fav-empty';
      empty.textContent='No favorites yet. Click the \u2606 beside any menu link to pin it here.';
      menu.appendChild(empty);
    }
    favorites.forEach(function(f){
      var item=document.createElement('li');
      var a=document.createElement('a');
      a.href=f.href;
      a.textContent=f.label;
      if(f.section){
        var small=document.createElement('small');
        small.className='zenx-fav-section';small.textContent=f.section;
        a.appendChild(small);
      }
      item.appendChild(a);menu.appendChild(item);
    });
    if(cfg.manageUrl){
      var divider=document.createElement('li');divider.className='divider';
      menu.appendChild(divider);
      var manage=document.createElement('li');
      var ma=document.createElement('a');
      ma.href=cfg.manageUrl;ma.className='zenx-fav-manage';
      ma.textContent='Manage favorites\u2026';
      manage.appendChild(ma);menu.appendChild(manage);
    }
    syncStars();
  }
  function toast(msg){
    var t=document.getElementById('zenx-fav-toast');
    if(!t){t=document.createElement('div');t.id='zenx-fav-toast';document.body.appendChild(t);}
    t.textContent=msg;t.classList.add('on');
    clearTimeout(t._zenxTimer);
    t._zenxTimer=setTimeout(function(){t.classList.remove('on');},2600);
  }
  // Star buttons on every submenu link (not in Favorites itself).
  var starButtons=[];
  side.querySelectorAll('li.dropdown:not(.zenx-favorites-li) > .dropdown-menu > li > a').forEach(function(a){
    var href=normHref(a);
    if(!href)return;
    var sectionLi=a.closest('li.dropdown');
    var section=sectionLi?cleanText(sectionLi.querySelector(':scope > a.dropdown-toggle')):'';
    var label=cleanText(a);
    if(!label)return;
    var row=a.parentNode;
    row.classList.add('zenx-fav-row');
    var btn=document.createElement('button');
    btn.type='button';btn.className='zenx-fav-star';
    btn.setAttribute('data-zenx-fav-href',href);
    btn.addEventListener('click',function(ev){
      ev.preventDefault();ev.stopPropagation();
      pinToggle({label:label,href:href,section:section},btn);
    });
    row.appendChild(btn);
    starButtons.push(btn);
  });
  function syncStars(){
    starButtons.forEach(function(btn){
      var pinned=isPinned(btn.getAttribute('data-zenx-fav-href'));
      btn.textContent=pinned?'\u2605':'\u2606';
      btn.classList.toggle('pinned',pinned);
      btn.setAttribute('aria-pressed',pinned?'true':'false');
      btn.title=pinned?'Remove from Favorites':'Add to Favorites';
      btn.setAttribute('aria-label',btn.title);
    });
  }
  function pinToggle(item,btn){
    var before=favorites.slice();
    if(isPinned(item.href)){
      favorites=favorites.filter(function(f){return f.href!==item.href;});
    }else{
      favorites.push(item);
    }
    render();
    btn.disabled=true;
    var body=new FormData();
    body.append('action','toggle');
    body.append('label',item.label);
    body.append('href',item.href);
    body.append('section',item.section||'');
    body.append('securityToken',cfg.token||'');
    fetch(cfg.endpoint,{method:'POST',body:body,credentials:'same-origin'})
      .then(function(r){return r.json();})
      .then(function(data){
        btn.disabled=false;
        if(data&&data.ok&&Array.isArray(data.favorites)){
          favorites=data.favorites;render();
          toast(data.pinned?'Added to Favorites':'Removed from Favorites');
        }else{
          favorites=before;render();
          toast('Could not save favorite. Reload the page and try again.');
        }
      })
      .catch(function(){
        btn.disabled=false;favorites=before;render();
        toast('Could not save favorite. Reload the page and try again.');
      });
  }
  // Hover/click flyout, mirroring the stock sections (the layout
  // script bound its handlers before this section existed).
  var hoverOK=window.matchMedia&&window.matchMedia('(hover:hover) and (pointer:fine)').matches;
  function position(){
    if(!inSidebar||window.innerWidth<=991)return; // stock menu: Bootstrap places it
    var sideRect=side.getBoundingClientRect();
    var liRect=li.getBoundingClientRect();
    menu.style.maxHeight=document.body.classList.contains('zenx-menu-top')?Math.max(120,window.innerHeight-sideRect.bottom-2)+'px':
      document.body.classList.contains('zenx-menu-bottom')?Math.max(120,sideRect.top-2)+'px':'';
    var h=menu.offsetHeight,w=menu.offsetWidth;
    if(document.body.classList.contains('zenx-menu-right')){
      menu.style.left=Math.max(8,sideRect.left-w+6)+'px';
      menu.style.top=Math.max(8,Math.min(liRect.top,window.innerHeight-h-8))+'px';
    }else if(document.body.classList.contains('zenx-menu-top')){
      menu.style.left=Math.max(8,Math.min(liRect.left,window.innerWidth-w-8))+'px';
      menu.style.top=(sideRect.bottom-6)+'px';
    }else if(document.body.classList.contains('zenx-menu-bottom')){
      menu.style.left=Math.max(8,Math.min(liRect.left,window.innerWidth-w-8))+'px';
      menu.style.top=Math.max(8,sideRect.top-h+6)+'px';
    }else{
      menu.style.left=Math.max(0,sideRect.right-6)+'px';
      menu.style.top=Math.max(8,Math.min(liRect.top,window.innerHeight-h-8))+'px';
    }
  }
  function setOpen(open){
    li.classList.toggle('open',open);
    toggle.setAttribute('aria-expanded',open?'true':'false');
    if(open)position();
  }
  var openTimer=null,closeTimer=null;
  // With the bar at the top or bottom, the way to an open list can cross
  // Favorites: while another list is open, only open once the pointer rests.
  function otherOpen(){
    var b=document.body.classList;
    return (b.contains('zenx-menu-top')||b.contains('zenx-menu-bottom'))
      &&!li.classList.contains('open')&&!!side.querySelector('li.dropdown.open');
  }
  function openSoon(){
    if(openTimer)clearTimeout(openTimer);
    openTimer=setTimeout(function(){
      openTimer=null;
      side.querySelectorAll('li.dropdown.open').forEach(function(x){if(x!==li)x.classList.remove('open');});
      setOpen(true);
    },otherOpen()?350:120);
  }
  li.addEventListener('mousemove',function(){
    if(openTimer&&otherOpen())openSoon();
  });
  li.addEventListener('mouseenter',function(){
    if(!inSidebar||!hoverOK||window.innerWidth<=991)return;
    if(closeTimer){clearTimeout(closeTimer);closeTimer=null;}
    openSoon();
  });
  function barMenu(){
    return document.body.classList.contains('zenx-menu-top')||document.body.classList.contains('zenx-menu-bottom');
  }
  function closeSoon(){
    if(closeTimer)clearTimeout(closeTimer);
    closeTimer=setTimeout(function(){closeTimer=null;setOpen(false);},barMenu()?900:250);
  }
  li.addEventListener('mouseleave',function(){
    if(openTimer){clearTimeout(openTimer);openTimer=null;}
    if(!inSidebar||!hoverOK||window.innerWidth<=991)return;
    closeSoon();
  });
  if(side)side.addEventListener('mousemove',function(ev){
    if(closeTimer&&barMenu()&&!li.contains(ev.target))closeSoon();
  });
  toggle.addEventListener('click',function(ev){
    ev.preventDefault();ev.stopPropagation();
    var open=!li.classList.contains('open');
    side.querySelectorAll('li.dropdown.open').forEach(function(x){
      if(x!==li)x.classList.remove('open');
    });
    setOpen(open);
  });
  render();
})();</script>
JS;
        echo "\n";

    }

    /** Product ids rendered on the category/product listing this request. */
    private $listingProductIds = [];

    public function __construct()
    {
        $this->attach($this, [
            'NOTIFY_ADMIN_FOOTER_END',
            // Fires once per product row while the listing renders, so
            // the footer pass below knows exactly which products are on
            // screen and can look up their action-icon state in bulk.
            'NOTIFY_ADMIN_PROD_LISTING_ADD_ACTION_ICONS',
            // Stock product-row event (all claimed versions): the
            // ACTION_ICONS event above only fires for category rows
            // in stock Zen Cart (and does not exist in 2.0.x), so
            // product ids are collected from ADD_ICON instead.
            'NOTIFY_ADMIN_PROD_LISTING_ADD_ICON',
            // v1.0.36: order coupon title link (see update()).
            'NOTIFY_ORDER_COUPON_LINK',
        ]);
    }

    public function update(&$callingClass, $eventID, $p1, &$p2)
    {
        if ($eventID === 'NOTIFY_ORDER_COUPON_LINK') {
            // v1.0.36: stock order totals link the coupon title to the
            // catalog popup_coupon_help page, whose guard requires the
            // catalog session cc_id to match - an admin has no such
            // session, so the popup dies with "Illegal Access" (and
            // destroys the catalog cart/session). In admin, point the
            // title at Coupon Admin for that coupon instead, new tab
            // so the order page stays put.
            $couponId = is_array($p1) ? (int)($p1['coupon_id'] ?? 0) : 0;
            if ($couponId > 0 && defined('FILENAME_COUPON_ADMIN')) {
                $p2 = '<a href="' . zen_href_link(FILENAME_COUPON_ADMIN, 'cid=' . $couponId . '&action=voucheredit')
                    . '" target="_blank" rel="noopener" title="Open this coupon in Coupon Admin">';
            }
            return;
        }
        if ($eventID === 'NOTIFY_ADMIN_PROD_LISTING_ADD_ICON') {
            // Stock event: $p1 is the product row itself.
            $product = $p1;
        } elseif ($eventID === 'NOTIFY_ADMIN_PROD_LISTING_ADD_ACTION_ICONS') {
            // Category rows fire this event with a category set; only
            // product rows carry action-icon state.
            if (!is_array($p1) || !empty($p1['category']) || empty($p1['product'])) {
                return;
            }
            $product = $p1['product'];
        } else {
            return;
        }
        $id = is_array($product)
            ? (int)($product['products_id'] ?? 0)
            : (int)($product->products_id ?? 0);
        if ($id > 0) {
            $this->listingProductIds[$id] = $id;
        }
    }

    /**
     * Product-listing action-icon state (v1.0.32): filled/highlighted
     * when the thing behind the icon is actually active, muted with a
     * dashed outline when it is not, so a row reads at a glance -
     * A = attributes (count, Please Choose/Select placeholders not
     * counted), $ = sale price active and/or quantity discounts,
     * * = meta tags set, single-image = main image (Image Handler),
     * stacked-images = additional images (count). Edit/delete/move/
     * copy have no on/off state and stay normal. A also takes over
     * the zenX Attribute Stock link: the standalone layers icon in
     * the status/quantity area is removed and, when the product has
     * attributes, A opens Attribute Stock for that product in a new
     * tab (replacing its stock attributes-controller link, per
     * Jimmie); with no attributes A keeps the stock link. Otherwise
     * decoration only: button class, tooltip and the
     * additional-images glyph change, no other link is touched.
     * Any lookup failure leaves the stock icons untouched.
     */
    private function listingActionIconState(): void
    {
        global $db;
        if (empty($this->listingProductIds) || !isset($db)) {
            return;
        }
        $ids = array_values($this->listingProductIds);
        $in = implode(',', array_map('intval', $ids));
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $table = static function (string $const, string $name) use ($prefix): string {
            return defined($const) ? (string)constant($const) : $prefix . $name;
        };
        $lang = isset($_SESSION['languages_id']) ? max(1, (int)$_SESSION['languages_id']) : 1;
        $state = [];
        foreach ($ids as $id) {
            $state[$id] = ['attr' => 0, 'special' => null, 'discounts' => 0,
                           'meta' => 0, 'mainImage' => 0, 'addImages' => 0, 'url' => ''];
        }
        try {
            // Attributes, placeholder values excluded (same rule as
            // zenX Attribute Stock: "Please Choose/Select" is not a
            // real attribute).
            $q = $db->Execute(
                "SELECT pa.products_id, COUNT(*) AS c FROM "
                . $table('TABLE_PRODUCTS_ATTRIBUTES', 'products_attributes') . " pa"
                . " LEFT JOIN " . $table('TABLE_PRODUCTS_OPTIONS_VALUES', 'products_options_values')
                . " pov ON pov.products_options_values_id = pa.options_values_id"
                . " AND pov.language_id = " . $lang
                . " WHERE pa.products_id IN (" . $in . ")"
                . " AND (pov.products_options_values_name IS NULL"
                . " OR pov.products_options_values_name NOT REGEXP"
                . " '^[^a-zA-Z]*please[[:space:]]+(choose|select)([^a-zA-Z]|$)')"
                . " GROUP BY pa.products_id"
            );
            while (!$q->EOF) {
                $state[(int)$q->fields['products_id']]['attr'] = (int)$q->fields['c'];
                $q->MoveNext();
            }
            // Sale price: status on and inside its date window
            // (0001-01-01 is the no-date sentinel).
            $q = $db->Execute(
                "SELECT products_id, specials_new_products_price FROM "
                . $table('TABLE_SPECIALS', 'specials')
                . " WHERE products_id IN (" . $in . ") AND status = 1"
                . " AND (specials_date_available IS NULL"
                . " OR specials_date_available <= '0001-01-01'"
                . " OR specials_date_available <= NOW())"
                . " AND (expires_date IS NULL"
                . " OR expires_date <= '0001-01-01'"
                . " OR expires_date >= NOW())"
            );
            while (!$q->EOF) {
                $state[(int)$q->fields['products_id']]['special'] =
                    (float)$q->fields['specials_new_products_price'];
                $q->MoveNext();
            }
            $q = $db->Execute(
                "SELECT products_id, COUNT(*) AS c FROM "
                . $table('TABLE_PRODUCTS_DISCOUNT_QUANTITY', 'products_discount_quantity')
                . " WHERE products_id IN (" . $in . ") GROUP BY products_id"
            );
            while (!$q->EOF) {
                $state[(int)$q->fields['products_id']]['discounts'] = (int)$q->fields['c'];
                $q->MoveNext();
            }
            // Meta tags: same fields the stock on/off class checks.
            $q = $db->Execute(
                "SELECT products_id FROM "
                . $table('TABLE_META_TAGS_PRODUCTS_DESCRIPTION', 'meta_tags_products_description')
                . " WHERE products_id IN (" . $in . ") AND language_id = " . $lang
                . " AND (TRIM(COALESCE(metatags_keywords, '')) <> ''"
                . " OR TRIM(COALESCE(metatags_description, '')) <> '')"
            );
            while (!$q->EOF) {
                $state[(int)$q->fields['products_id']]['meta'] = 1;
                $q->MoveNext();
            }
            $q = $db->Execute(
                "SELECT p.products_id, p.products_image, pt.type_handler FROM "
                . $table('TABLE_PRODUCTS', 'products') . " p"
                . " LEFT JOIN " . $table('TABLE_PRODUCT_TYPES', 'product_types')
                . " pt ON pt.type_id = p.products_type"
                . " WHERE p.products_id IN (" . $in . ")"
            );
            while (!$q->EOF) {
                $pid = (int)$q->fields['products_id'];
                $state[$pid]['mainImage'] =
                    trim((string)($q->fields['products_image'] ?? '')) !== '' ? 1 : 0;
                // Storefront link (v1.0.34): catalog URL for this
                // product's own info page, built the stock admin way
                // so a URI-mapping plugin that intercepts catalog
                // links can pretty it; otherwise the plain
                // index.php?main_page=...&products_id=... URL, which
                // the storefront redirects to the pretty URL.
                $handler = trim((string)($q->fields['type_handler'] ?? ''));
                if ($handler === '') {
                    $handler = defined('FILENAME_PRODUCT_INFO')
                        ? (string)FILENAME_PRODUCT_INFO : 'product_info';
                } elseif (substr($handler, -5) !== '_info') {
                    // type_handler is e.g. 'product'; its info page
                    // is 'product_info' (zen_get_info_page()).
                    $handler .= '_info';
                }
                if (function_exists('zen_catalog_href_link')) {
                    $state[$pid]['url'] = html_entity_decode(
                        zen_catalog_href_link($handler, 'products_id=' . $pid),
                        ENT_QUOTES, 'UTF-8');
                }
                $q->MoveNext();
            }
            // Additional images table may not exist on older Zen Cart
            // (2.0.x has no such table) - check first: a failed Zen
            // Cart query is fatal, try/catch does not save it.
            $addImagesTable = $table('TABLE_PRODUCTS_ADDITIONAL_IMAGES', 'products_additional_images');
            $like = str_replace(['\\', '_', '%'], ['\\\\', '\\_', '\\%'], $addImagesTable);
            $exists = $db->Execute("SHOW TABLES LIKE '" . zen_db_input($like) . "'");
            if (!$exists->EOF) {
                $q = $db->Execute(
                    "SELECT products_id, COUNT(*) AS c FROM "
                    . $addImagesTable
                    . " WHERE products_id IN (" . $in . ") GROUP BY products_id"
                );
                while (!$q->EOF) {
                    $state[(int)$q->fields['products_id']]['addImages'] = (int)$q->fields['c'];
                    $q->MoveNext();
                }
            }
        } catch (Throwable $e) {
            return;
        }
        $symbol = '$';
        try {
            $symbol = ZenxAdminSkinManager::currencySymbol();
        } catch (Throwable $e) {
        }
        // Additional Images fallback (v1.0.40): if that plugin's
        // observer is loaded but its button is absent from a row
        // (reported Dec 26: only the Image Handler button showed),
        // the footer script below injects the stacked-images
        // button itself. No plugin = no invented link.
        $addImagesPlugin = class_exists('zcObserverZenxAdditionalImages', false);
        $addImagesUrl = '';
        if ($addImagesPlugin) {
            $addImagesFile = defined('FILENAME_ZENX_ADDITIONAL_IMAGES')
                ? FILENAME_ZENX_ADDITIONAL_IMAGES : 'zenx_additional_images';
            $addImagesUrl = function_exists('zen_href_link')
                ? zen_href_link($addImagesFile, 'pID=__PID__')
                : 'index.php?cmd=' . $addImagesFile . '&pID=__PID__';
        }
        echo '<script>window.__zenxListingState='
            . json_encode(['symbol' => $symbol, 'products' => $state,
                           'addImagesPlugin' => $addImagesPlugin,
                           'addImagesUrl' => $addImagesUrl],
                          JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
            . ';</script>' . "\n";
        echo <<<'JS'
<script>(function(){
  var data=window.__zenxListingState||{};
  var products=data.products||{};
  var symbol=data.symbol||'$';
  function decorate(btn,on,title){
    if(!btn)return;
    btn.classList.remove('zenx-state-on','zenx-state-off');
    btn.classList.add(on?'zenx-state-on':'zenx-state-off');
    btn.setAttribute('title',title);
    btn.setAttribute('aria-label',title);
  }
  document.querySelectorAll('tr.product-listing-row[data-pid]').forEach(function(row){
    var st=products[row.getAttribute('data-pid')];
    if(!st)return;
    var cell=row.querySelector('td.actions');
    if(!cell)return;
    // Storefront link (v1.0.34): external-link button at the end of
    // the row's action group, opening the live product page in a new
    // tab so the listing (and its search/filter) stays put.
    if(st.url&&!cell.querySelector('.zenx-storefront-btn')){
      var view=document.createElement('a');
      view.className='btn btn-default zenx-storefront-btn';
      view.href=st.url;
      view.target='_blank';
      view.rel='noopener';
      view.title='View on storefront (new tab)';
      view.setAttribute('aria-label','View on storefront (new tab)');
      view.innerHTML='<i class="fa-solid fa-arrow-up-right-from-square fa-lg" aria-hidden="true"></i>';
      var group=cell.querySelector('.btn-group')||cell;
      group.appendChild(view);
    }
    // A carries the Attribute Stock link (v1.0.32): the standalone
    // layers icon zenX Attribute Stock puts in the status/quantity
    // area is removed from the row and its link moved onto A, opening
    // in a new tab like the product-edit Attribute Stock button, so
    // there is one entry per row, not two. With no attributes (or
    // Attribute Stock not installed, so no layers link exists) A
    // keeps its stock attributes-controller link.
    var aBtn=cell.querySelector('.btn-attributes-on,.btn-attributes-off');
    var layers=null;
    row.querySelectorAll('a[href*="zenx_attribute_stock"]').forEach(function(a){
      if(!layers&&a.querySelector('.fa-layer-group'))layers=a;
    });
    var variantNote='';
    if(layers){
      var m=(layers.getAttribute('title')||'').match(/(\d+) variant/);
      if(m)variantNote=', '+m[1]+' variant row'+(m[1]==='1'?'':'s');
      if(aBtn&&st.attr>0){
        aBtn.setAttribute('href',layers.getAttribute('href'));
        aBtn.setAttribute('target','_blank');
        aBtn.setAttribute('rel','noopener');
      }
      layers.remove();
    }
    decorate(aBtn, st.attr>0,
      st.attr>0
        ? (layers ? 'Attributes ('+st.attr+variantNote+') - click to open Attribute Stock in a new tab'
                  : 'Attributes ('+st.attr+') - click to edit')
        : 'No attributes - click to add');
    var sale=st.special!==null&&st.special!==undefined;
    var priceTitle;
    if(sale&&st.discounts>0)priceTitle='Sale price active ('+symbol+Number(st.special).toFixed(2)+') + quantity discounts ('+st.discounts+') - Price Manager';
    else if(sale)priceTitle='Sale price active ('+symbol+Number(st.special).toFixed(2)+') - Price Manager';
    else if(st.discounts>0)priceTitle='Quantity discounts ('+st.discounts+'), no sale price - Price Manager';
    else priceTitle='No sale price or quantity discounts - Price Manager';
    decorate(cell.querySelector('.btn-pricemanager-on,.btn-pricemanager-on-enabled,.btn-pricemanager-off'),
      sale||st.discounts>0, priceTitle);
    decorate(cell.querySelector('.btn-metatags-on,.btn-metatags-off'),
      !!st.meta,
      st.meta ? 'Meta tags set - click to edit' : 'No meta tags - click to add');
    if(data.addImagesPlugin&&data.addImagesUrl&&!cell.querySelector('a[href*="zenx_additional_images"],a.btn-additional-images')){
      var addBtn=document.createElement('a');
      addBtn.className='btn btn-sm btn-default btn-additional-images zenx-additional-images-btn';
      addBtn.href=data.addImagesUrl.replace('__PID__',row.getAttribute('data-pid'));
      addBtn.setAttribute('role','button');
      addBtn.title='Additional Images';
      addBtn.setAttribute('aria-label','Additional Images');
      addBtn.innerHTML='<i class="fa-solid fa-images fa-lg" aria-hidden="true"></i>';
      var grp=cell.querySelector('.btn-group')||cell;
      var sf=grp.querySelector('.zenx-storefront-btn');
      if(sf)grp.insertBefore(addBtn,sf);else grp.appendChild(addBtn);
    }
    cell.querySelectorAll('a.btn-imagehandler,a.btn-additional-images').forEach(function(btn){
      var href=btn.getAttribute('href')||'';
      var title=btn.getAttribute('title')||'';
      if(/additional_images/i.test(href)||/additional images/i.test(title)){
        // Stacked-images glyph so it cannot be mistaken for the
        // single main-image (Image Handler) button beside it.
        btn.innerHTML='<i class="fa-solid fa-images fa-lg" aria-hidden="true"></i>';
        btn.classList.add('zenx-additional-images-btn');
        decorate(btn, st.addImages>0,
          st.addImages>0 ? 'Additional images ('+st.addImages+') - click to manage'
                         : 'No additional images - click to add');
      }else{
        btn.classList.add('zenx-main-image-btn');
        decorate(btn, !!st.mainImage,
          st.mainImage ? 'Main image set - Image Handler'
                       : 'No main image - Image Handler');
      }
    });
  });
})();</script>
JS;
        echo "\n";
    }


    /**
     * Order-page polish (runs skin on or off; display only):
     * - Order totals: long titles (freight method strings) wrap
     *   instead of overflowing the totals table off-screen; amount
     *   column stays on one line.
     * - Discount amounts (coupon / gift voucher / group pricing)
     *   show their minus sign: stock stores the minus only as the
     *   &#8209; entity in the totals text field, while the admin
     *   order page formats the positive value, so a discount read
     *   as a charge. Any literal &#8209; left in page text is also
     *   rendered as a real minus.
     */
    private function orderPagePolish(): void
    {
        // Admin header brand stays store-name text (logo swap from
        // v1.0.36 removed at shop request v1.0.37; invoice PDF logo
        // is separate, in zenX Order Payments).
        echo '<style>'
            . '.ot-coupon-Text,.ot-gv-Text,.ot-group-pricing-Text,td[class*="-Text"]{white-space:normal !important;overflow-wrap:anywhere;word-break:break-word;max-width:520px;}'
            . 'td[class*="-Amount"]{white-space:nowrap;}'
            . '</style>' . "\n";
        echo '<script>(function(){'
            // minus sign on discount amount cells
            . 'document.querySelectorAll(".ot-coupon-Amount,.ot-gv-Amount,.ot-group-pricing-Amount").forEach(function(td){'
            . 'var t=td.textContent.trim();if(t&&t.charAt(0)!=="-"&&t.charAt(0)!=="\\u2212"&&/[0-9]/.test(t)){td.textContent="\\u2212"+t;}});'
            // literal entity left in any text node
            . 'var w=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT);var n;'
            . 'while(n=w.nextNode()){if(n.nodeValue.indexOf("&#8209;")!==-1){n.nodeValue=n.nodeValue.split("&#8209;").join("\\u2212");}}'
            . '})();</script>' . "\n";
    }

    public function updateNotifyAdminFooterEnd(&$callingClass, $notifier)
    {
        if (empty($_SESSION['admin_id'])) {
            return;
        }
        // Stock Zen Cart 2.x prints the menu without .main-tier; tag it so
        // the sidebar, favorites and styles below can find it.
        echo '<script>(function(){var c=document.querySelector(".navbar-adm1-collapse");'
            . 'var n=c&&c.closest("nav");if(n)n.classList.add("main-tier");})();</script>' . "\n";
        $this->zenBooksHeaderButton();
        $this->adminSearchBox();
        $manager = dirname(__DIR__) . '/ZenxAdminSkinManager.php';
        if (!file_exists($manager)) {
            return;
        }
        require_once $manager;
        $prefs = ZenxAdminSkinManager::getPrefs((int)$_SESSION['admin_id']);
        $this->orderPagePolish();
        if (empty($prefs['enabled'])) {
            // Skin off = stock look, but Favorites are the admin's
            // pinned modules, not part of the skin: changing or
            // turning off the skin must not make them disappear.
            // They ride on the stock menu instead of the sidebar.
            $this->favoritesMenu($prefs);
            return;
        }
        $primary = ZenxAdminSkinManager::cleanColor($prefs['primary'], '#1b3a5c');
        $accent = ZenxAdminSkinManager::cleanColor($prefs['accent'], '#2f80ed');
        $listingIcon = ZenxAdminSkinManager::listingIconColor($accent);
        $listingIconText = ZenxAdminSkinManager::contrastText($listingIcon);
        $heading = preg_match('/^#[0-9a-f]{6}$/', (string)($prefs['heading_color'] ?? ''))
            ? $prefs['heading_color'] : $primary;
        $headingText = ZenxAdminSkinManager::contrastText($heading);
        // Normally already set in the head (no flash); repeated here as
        // the fallback for pages that never load the head injection.
        echo '<style>:root{' . ZenxAdminSkinManager::readableVars($primary, $accent, $heading) . '--zenx-accent:' . $accent .
            ';--zenx-listing-icon:' . $listingIcon .
            ';--zenx-listing-icon-text:' . $listingIconText .
            ';--zenx-heading:' . $heading . ';--zenx-heading-text:' . $headingText .
            ';}</style>' . "\n";
        $cmdEarly = is_string($_GET['cmd'] ?? null) ? $_GET['cmd'] : '';
        $bodyClasses = '"' . implode('","', ZenxAdminSkinManager::bodyClasses($prefs, $cmdEarly)) . '"';
        echo '<script>document.body.classList.add(' . $bodyClasses . ');</script>' . "\n";
        if ($cmdEarly === 'category_product_listing') {
            $this->listingActionIconState();
        }
        // Layout: move the stock main-tier menu into a left sidebar.
        // Pure DOM move - every link/permission is the stock menu's own.
        echo <<<'JS'
<script>(function(){
  if(document.getElementById('zenx-sidebar'))return;
  var nav=document.querySelector('nav.main-tier');
  if(!nav)return;
  var side=document.createElement('aside');side.id='zenx-sidebar';
  side.innerHTML='<div class="zenx-brand"><span class="zenx-brand-text">zenX<small>ADMIN</small></span>'
    +'<button type="button" id="zenx-collapse" title="Collapse menu" aria-label="Collapse menu">&#9776;</button></div>';
  document.body.appendChild(side);
  side.appendChild(nav);
  var scrim=document.createElement('div');scrim.id='zenx-scrim';document.body.appendChild(scrim);
  document.body.classList.add('zenx-layout');
  // Top/bottom menu bars sit under the stock topbar / at the foot;
  // measure the topbar so nothing overlaps at any width.
  function layoutOffsets(){
    var pos=document.body.classList.contains('zenx-menu-top')?'top':
      document.body.classList.contains('zenx-menu-bottom')?'bottom':'';
    document.body.style.paddingTop='';document.body.style.paddingBottom='';
    side.style.top='';
    // What the bar covers at the top / foot of the window, for buttons and
    // sticky rows that Zen Cart and this plugin pin to those edges.
    var root=document.documentElement.style;
    root.removeProperty('--zenx-bar-top');root.removeProperty('--zenx-bar-bottom');
    if(!pos||window.innerWidth<=991)return;
    if(pos==='top'){
      var tt=document.querySelector('.top-tier');
      var h=tt?tt.getBoundingClientRect().height:0;
      side.style.top=h+'px';
      document.body.style.paddingTop=(h+side.offsetHeight)+'px';
      root.setProperty('--zenx-bar-top',(h+side.offsetHeight)+'px');
    }else{
      document.body.style.paddingBottom=side.offsetHeight+'px';
      root.setProperty('--zenx-bar-bottom',side.offsetHeight+'px');
    }
  }
  layoutOffsets();
  window.addEventListener('resize',layoutOffsets);
  window.addEventListener('load',layoutOffsets); // fonts can change the bar's height
  if(window.ResizeObserver)new ResizeObserver(layoutOffsets).observe(side); // so can the menu itself
  try{if(localStorage.getItem('zenx-collapsed')==='1')document.body.classList.add('zenx-collapsed');}catch(e){}
  document.getElementById('zenx-collapse').addEventListener('click',function(){
    if(window.innerWidth<=991){document.body.classList.remove('zenx-sidebar-open');return;}
    // Sidebar width animates; an open flyout would be left floating
    // at the old edge, so close it (hover reopens at the new edge).
    side.querySelectorAll('li.dropdown.open').forEach(function(x){
      x.classList.remove('open');
    });
    var c=document.body.classList.toggle('zenx-collapsed');
    try{localStorage.setItem('zenx-collapsed',c?'1':'0');}catch(e){}
  });
  scrim.addEventListener('click',function(){document.body.classList.remove('zenx-sidebar-open');});
  // Mobile: stock topbar hamburger opens the sidebar instead.
  var tog=document.querySelector('.top-tier .navbar-toggle');
  if(tog){tog.addEventListener('click',function(ev){
    if(window.innerWidth<=991){ev.preventDefault();ev.stopPropagation();
      document.body.classList.toggle('zenx-sidebar-open');}
  },true);}
  if(!tog){
    var mb=document.createElement('button');mb.type='button';mb.id='zenx-menu-btn';
    mb.title='Menu';mb.setAttribute('aria-label','Menu');mb.innerHTML='&#9776;';
    mb.addEventListener('click',function(){document.body.classList.toggle('zenx-sidebar-open');});
    document.body.appendChild(mb);
  }
  // Sidebar sections: hover opens a flyout panel to the RIGHT of
  // the sidebar (mega-menu style) - the sidebar list itself never
  // moves or grows, so there is nothing to scroll past. Leaving
  // closes. Click still works for touch / no-hover devices, and
  // on mobile the submenu stays an inline accordion (CSS).
  var hoverOK=window.matchMedia&&window.matchMedia('(hover:hover) and (pointer:fine)').matches;
  // Flyout heading (section name) + two columns for long sections.
  side.querySelectorAll('li.dropdown').forEach(function(li){
    var menu=li.querySelector(':scope > .dropdown-menu');
    var t=li.querySelector(':scope > a.dropdown-toggle');
    if(!menu||!t)return;
    if(menu.querySelectorAll(':scope > li > a').length>16){
      menu.classList.add('zenx-flyout-wide');
    }
    if(!menu.querySelector(':scope > li.zenx-flyout-title')){
      var head=document.createElement('li');
      head.className='zenx-flyout-title';
      head.textContent=(t.textContent||'').replace(/\s+/g,' ').trim();
      menu.insertBefore(head,menu.firstChild);
    }
  });
  // The panel is position:fixed; anchor it to the hovered item,
  // flush with the sidebar's right edge, clamped inside the
  // viewport (a long panel scrolls internally via CSS max-height).
  function positionFlyout(li){
    if(window.innerWidth<=991)return;
    var menu=li.querySelector(':scope > .dropdown-menu');
    if(!menu)return;
    var sideRect=side.getBoundingClientRect();
    var liRect=li.getBoundingClientRect();
    menu.style.maxHeight=document.body.classList.contains('zenx-menu-top')?Math.max(120,window.innerHeight-sideRect.bottom-2)+'px':
      document.body.classList.contains('zenx-menu-bottom')?Math.max(120,sideRect.top-2)+'px':'';
    var h=menu.offsetHeight, w=menu.offsetWidth;
    if(document.body.classList.contains('zenx-menu-right')){
      menu.style.left=Math.max(8,sideRect.left-w+6)+'px';
      menu.style.top=Math.max(8,Math.min(liRect.top,window.innerHeight-h-8))+'px';
    }else if(document.body.classList.contains('zenx-menu-top')){
      menu.style.left=Math.max(8,Math.min(liRect.left,window.innerWidth-w-8))+'px';
      menu.style.top=(sideRect.bottom-6)+'px';
    }else if(document.body.classList.contains('zenx-menu-bottom')){
      menu.style.left=Math.max(8,Math.min(liRect.left,window.innerWidth-w-8))+'px';
      menu.style.top=Math.max(8,sideRect.top-h+6)+'px';
    }else{
      menu.style.left=Math.max(0,sideRect.right-6)+'px';
      menu.style.top=Math.max(8,Math.min(liRect.top,window.innerHeight-h-8))+'px';
    }
  }
  function setOpen(li,open){
    li.classList.toggle('open',open);
    var t=li.querySelector(':scope > a.dropdown-toggle');
    if(t)t.setAttribute('aria-expanded',open?'true':'false');
    if(open)positionFlyout(li);
  }
  // Keep an open flyout glued to its item if the sidebar scrolls
  // or the window resizes; close it if we drop to mobile width.
  function repositionOpen(){
    if(window.innerWidth<=991){
      side.querySelectorAll('li.dropdown.open').forEach(function(x){setOpen(x,false);});
      return;
    }
    side.querySelectorAll('li.dropdown.open').forEach(positionFlyout);
  }
  window.addEventListener('resize',repositionOpen);
  side.addEventListener('scroll',repositionOpen,{passive:true});
  function closeOthers(keep){
    side.querySelectorAll('li.dropdown.open').forEach(function(x){
      if(x!==keep)setOpen(x,false);
    });
  }
  // Focus-open only for keyboard navigation: a mouse/touch tap also
  // focuses the toggle, and opening on that focus would make the
  // following click close the section again.
  var keyboardNav=false;
  document.addEventListener('keydown',function(ev){
    if(ev.key==='Tab')keyboardNav=true;
  },true);
  document.addEventListener('mousedown',function(){keyboardNav=false;},true);
  document.addEventListener('touchstart',function(){keyboardNav=false;},
    {capture:true,passive:true});
  side.querySelectorAll('li.dropdown').forEach(function(li){
    var openTimer=null,closeTimer=null,suppress=false;
    function clearTimers(){
      if(openTimer){clearTimeout(openTimer);openTimer=null;}
      if(closeTimer){clearTimeout(closeTimer);closeTimer=null;}
    }
    function barMenu(){
      return document.body.classList.contains('zenx-menu-top')||document.body.classList.contains('zenx-menu-bottom');
    }
    // With the bar at the top or bottom, the way to an open list can cross
    // other groups: while one is open, another only opens once the pointer
    // rests on it.
    function otherOpen(){return barMenu()&&!!side.querySelector('li.dropdown.open');}
    function openSoon(){
      if(openTimer)clearTimeout(openTimer);
      openTimer=setTimeout(function(){
        openTimer=null;closeOthers(li);setOpen(li,true);
      },otherOpen()?350:120);
    }
    li.addEventListener('mousemove',function(){
      if(openTimer&&otherOpen())openSoon();
    });
    li.addEventListener('mouseenter',function(){
      if(!hoverOK||window.innerWidth<=991)return;
      if(closeTimer){clearTimeout(closeTimer);closeTimer=null;}
      if(suppress||li.classList.contains('open'))return;
      // Small intent delay so sweeping down the sidebar does not
      // flash every section open.
      openSoon();
    });
    // Grace period so moving into the submenu (or briefly off
    // the edge) does not slam it shut.
    function closeSoon(){
      if(closeTimer)clearTimeout(closeTimer);
      closeTimer=setTimeout(function(){
        closeTimer=null;setOpen(li,false);
      },barMenu()?900:250);
    }
    li.addEventListener('mouseleave',function(){
      suppress=false;
      if(openTimer){clearTimeout(openTimer);openTimer=null;}
      if(!hoverOK||window.innerWidth<=991)return;
      closeSoon();
    });
    // A slow pointer still travelling along the bar to the list keeps it open.
    side.addEventListener('mousemove',function(ev){
      if(closeTimer&&barMenu()&&!li.contains(ev.target))closeSoon();
    });
    // Keyboard: tabbing into a section opens it, tabbing out closes.
    li.addEventListener('focusin',function(){
      if(!keyboardNav||window.innerWidth<=991)return;
      clearTimers();closeOthers(li);setOpen(li,true);
    });
    li.addEventListener('focusout',function(ev){
      if(li.contains(ev.relatedTarget))return;
      if(!li.matches(':hover'))setOpen(li,false);
    });
    li._zenxSuppressHover=function(){suppress=true;clearTimers();};
  });
  side.addEventListener('click',function(ev){
    var a=ev.target.closest?ev.target.closest('li.dropdown > a.dropdown-toggle'):null;
    if(!a)return;
    var li=a.parentNode, was=li.classList.contains('open');
    closeOthers(null);
    if(was){
      // Clicking a hover-opened section closes it and keeps it
      // closed until the pointer leaves and comes back.
      ev.preventDefault();ev.stopPropagation();
      if(li._zenxSuppressHover)li._zenxSuppressHover();
    }else{
      // Let Bootstrap's dropdown toggle open it (touch / click),
      // then anchor the flyout once it is visible.
      setTimeout(function(){
        if(li.classList.contains('open'))positionFlyout(li);
      },0);
    }
  },true);
})();</script>
JS;
        echo "\n";


        $this->favoritesMenu($prefs);

        // Product edit page redesign: regroup the stock form's fields
        // into section cards with a section nav + sticky save bar.
        // Pure DOM move of the existing fields - names/values/submit
        // are untouched, so saving works the same as stock.
        if ($cmdEarly === 'product') {
            // Attribute Stock shortcut (v1.0.30, label shortened v1.0.31): from the
            // product edit page straight to that product's variant
            // stock screen, when it has attributes.
            global $db;
            $zenxPosmPid = max(0, (int)($_GET['pID'] ?? $_GET['products_id'] ?? 0));
            $zenxPosmAttrs = 0;
            $zenxPosmVariants = 0;
            if ($zenxPosmPid > 0 && isset($db) && is_object($db)) {
                $pfx = defined('DB_PREFIX') ? DB_PREFIX : '';
                $r = $db->Execute("SELECT COUNT(*) AS c FROM {$pfx}products_attributes WHERE products_id = $zenxPosmPid");
                if (!$r->EOF) $zenxPosmAttrs = (int)$r->fields['c'];
                // products_options_stock belongs to the POSM plugin;
                // stock Zen Cart does not create it, and a query on
                // a missing table is fatal in the admin (dieOnErrors)
                // - try/catch does not save it. Check first, exactly
                // as for the additional-images table above (v1.0.41).
                $posmTable = $pfx . 'products_options_stock';
                $posmLike = str_replace(['\\', '_', '%'], ['\\\\', '\\_', '\\%'], $posmTable);
                $posmExists = $db->Execute("SHOW TABLES LIKE '" . zen_db_input($posmLike) . "'");
                if (!$posmExists->EOF) {
                    $r = $db->Execute("SELECT COUNT(*) AS c FROM {$posmTable} WHERE products_id = $zenxPosmPid");
                    if (!$r->EOF) $zenxPosmVariants = (int)$r->fields['c'];
                }
            }
            $zenxPosmUrl = '';
            if ($zenxPosmPid > 0 && $zenxPosmAttrs > 0 && defined('FILENAME_ZENX_ATTRIBUTE_STOCK')) {
                $zenxPosmUrl = html_entity_decode(zen_href_link(
                    FILENAME_ZENX_ATTRIBUTE_STOCK,
                    'tab=product&products_id=' . $zenxPosmPid), ENT_QUOTES, 'UTF-8');
            }
            $zenxPosmCfg = json_encode([
                'pid' => $zenxPosmPid, 'attrs' => $zenxPosmAttrs,
                'variants' => $zenxPosmVariants, 'url' => $zenxPosmUrl,
                'installed' => defined('FILENAME_ZENX_ATTRIBUTE_STOCK'),
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            echo '<script>window.zenxPosm=' . $zenxPosmCfg . ';</script>' . "\n";
            echo <<<'JS'
<script>(function(){
  var form=document.querySelector('form[name="new_product"]');
  if(!form||document.getElementById('zenx-prod-nav'))return;
  if(!form.querySelector('[name^="products_name"]'))return; // preview page: leave stock
  var defs=[['basics','Basics'],['pricing','Pricing'],['inventory','Inventory & IDs'],
    ['description','Description'],['images','Images'],['shipping','Shipping'],['extra','More fields']];
  var sections={},wrap=document.createElement('div');wrap.className='zenx-prod-sections';
  defs.forEach(function(d){
    var s=document.createElement('section');s.className='zenx-prod-section';
    s.id='zenx-sec-'+d[0];s.innerHTML='<h2 class="zenx-prod-section-title">'+d[1]+'</h2>';
    sections[d[0]]=s;wrap.appendChild(s);
  });
  function classify(node){
    if(node.classList){
      if(node.classList.contains('product-tax-prices'))return'pricing';
      if(node.classList.contains('product-images-area'))return'images';
      if(node.classList.contains('product-shipping-measurements')||
         node.classList.contains('product-freightquote'))return'shipping';
    }
    var names=[];
    node.querySelectorAll&&node.querySelectorAll('input,select,textarea').forEach(function(f){
      names.push(((f.name||'')+' '+(f.id||'')).toLowerCase());
    });
    var n=names.join(' ');
    if(/products_description/.test(n))return'description';
    if(/products_image|additional_image/.test(n))return'images';
    // Shipping before pricing: free-shipping flags and shipper
    // fields (Elite zenx_custom_field_value / zenx_elite_*,
    // legacy shipping_tag / individual_shipping_rate) belong in
    // Shipping, not Pricing or More fields. Price/cost/MAP field
    // names match none of the shipping patterns, so they still
    // fall through to pricing below.
    if(/zenx_custom_field_value|zenx_elite_always_free_shipping|zenx_elite_never_free_shipping|zenx_elite_units_per_pallet|shipping_tag|individual_shipping_rate|weight|length|width|height|freight|virtual|free_shipping|ships/.test(n))return'shipping';
    if(/price|cost|map_|tax_class|is_free|is_call|priced_by|discount/.test(n))return'pricing';
    if(/quantity|qty|model|mpn|barcode|mixed/.test(n))return'inventory';
    if(/master_category|products_status|date_available|manufacturers|products_name/.test(n))return'basics';
    return'extra';
  }
  // Keep heading + stock buttons where they are; move everything after.
  var kids=Array.prototype.slice.call(form.childNodes),anchor=null;
  kids.forEach(function(node){
    if(!anchor&&node.nodeType===1&&node.classList&&
       (node.classList.contains('form-group')||node.classList.contains('well')))anchor=node;
  });
  if(!anchor)return;
  // Stock heading row is floated columns (h3.col-sm-11 + image
  // col-sm-1 + .floatButton, plus plugin buttons e.g. SEO). Left
  // as-is, nav/sections flow around those floats into a narrow
  // right-hand column with a huge blank area. Regroup everything
  // before the first field into one flex header row, then nav,
  // then sections - all full width, content starts immediately.
  var head=document.createElement('div');head.className='zenx-prod-head';
  form.insertBefore(head,anchor);
  kids.forEach(function(node){
    if(node===anchor)return;
    if(node.nodeType===1&&node.tagName==='INPUT'&&node.type==='hidden')return;
    if(head.contains(node))return;
    // Only pre-anchor nodes: stop once we pass the anchor.
    if(anchor.compareDocumentPosition(node)&Node.DOCUMENT_POSITION_PRECEDING){
      head.appendChild(node);
    }
  });
  var nav=document.createElement('div');nav.id='zenx-prod-nav';nav.className='zenx-prod-nav';
  form.insertBefore(nav,anchor);form.insertBefore(wrap,anchor);
  var started=false;
  kids.forEach(function(node){
    if(node.nodeType!==1)return;
    if(!started){if(node===anchor)started=true;else return;}
    if(node.tagName==='HR'){node.parentNode.removeChild(node);return;}
    sections[classify(node)].appendChild(node);
  });
  // Drop empty sections, build nav for the rest.
  defs.forEach(function(d){
    var s=sections[d[0]];
    if(s.children.length<2){s.parentNode.removeChild(s);return;}
    var b=document.createElement('button');b.type='button';b.textContent=d[1];
    b.setAttribute('data-target',s.id);
    b.addEventListener('click',function(){
      document.getElementById(s.id).scrollIntoView({behavior:'smooth',block:'start'});
    });
    nav.appendChild(b);
  });
  // Highlight money fields (price / cost / MAP / wholesale).
  form.querySelectorAll('input').forEach(function(f){
    var key=((f.name||'')+' '+(f.id||'')).toLowerCase();
    if(/price|cost|map_price/.test(key)&&f.type!=='hidden'){
      f.classList.add('zenx-money-input');
      var g=f.closest('.form-group');if(g)g.classList.add('zenx-money');
    }
    if(/^products_name/.test(f.name||''))f.classList.add('zenx-name-input');
  });
  // Sticky save bar: a second submit (same form, same action) + cancel.
  var bar=document.createElement('div');bar.className='zenx-save-bar';
  var nameInput=form.querySelector('[name^="products_name"]');
  var label=document.createElement('span');label.className='zenx-save-label';
  label.textContent=nameInput&&nameInput.value?nameInput.value:'New product';
  bar.appendChild(label);
  var cancel=form.querySelector('.floatButton a.btn');
  if(cancel){var c=cancel.cloneNode(true);c.className='btn btn-default';bar.appendChild(c);}
  var save=document.createElement('button');save.type='submit';
  save.className='btn btn-primary zenx-save-btn';
  var stockBtn=form.querySelector('.floatButton button[type="submit"]');
  save.textContent=(stockBtn?stockBtn.textContent.trim():'Preview')+' / Save';
  bar.appendChild(save);form.appendChild(bar);
  // Hide the stock Preview/Cancel buttons now that the sticky bar
  // replaces them. Stock puts them in .floatButton, which core CSS
  // fixes at bottom:100px - so they floated just above the sticky
  // bar as a duplicate pair. Only hidden when the bar exists (this
  // code path); the preview page and skin-off keep stock buttons.
  form.classList.add('zenx-has-save-bar');
  form.querySelectorAll('.floatButton').forEach(function(el){
    if(!bar.contains(el))el.classList.add('zenx-stock-actions');
  });
  form.querySelectorAll('button[type="submit"],input[type="submit"],a.btn').forEach(function(el){
    if(bar.contains(el))return;
    var txt=(el.textContent||el.value||'').trim();
    if(/^(preview|cancel)$/i.test(txt))el.classList.add('zenx-stock-actions');
  });
  if(nameInput)nameInput.addEventListener('input',function(){
    label.textContent=nameInput.value||'New product';});
  // POSM / Attribute Stock button at the right end of the nav.
  (function(){
    var cfg=window.zenxPosm||{};
    if(cfg.url){
      var a=document.createElement('a');
      a.className='zenx-posm-btn';a.href=cfg.url;a.target='_blank';a.rel='noopener';
      a.textContent='Attribute Stock'+(cfg.variants?' ('+cfg.variants+' variant'+(cfg.variants===1?'':'s')+')':'');
      a.title='Open this product in zenX Attribute Stock (new tab, unsaved edits stay here)';
      nav.appendChild(a);
    }else{
      var b=document.createElement('button');
      b.type='button';b.className='zenx-posm-btn';b.disabled=true;
      b.textContent='Attribute Stock';
      b.title=!cfg.pid?'Save the product first, then add attributes to use Attribute Stock'
        :(!cfg.installed?'zenX Attribute Stock is not installed/enabled'
        :'This product has no attributes yet - add attributes first, then Attribute Stock opens here');
      nav.appendChild(b);
    }
  })();
  // Active nav pill while scrolling.
  var btns=nav.querySelectorAll('button[data-target]');
  function spy(){
    var cur=btns[0];
    btns.forEach(function(b){
      var s=document.getElementById(b.getAttribute('data-target'));
      if(s&&s.getBoundingClientRect().top<220)cur=b;
    });
    btns.forEach(function(b){b.classList.toggle('active',b===cur);});
  }
  window.addEventListener('scroll',spy,{passive:true});spy();
})();</script>
JS;
            echo "\n";
        }

        // Big description editors (v1.0.27 editor maximize, one button per editor): label above, editor
        // full width and tall, drag grip bottom-right to resize
        // width+height (size remembered per browser). No overlay
        // bar - the grip sits in the editor's own corner.
        echo <<<'JS'
<script>(function(){
  function tag(){
    // Dedupe sweep (v1.0.27): the plain textarea is tagged first,
    // then CKEditor replaces it and the rich editor is tagged too,
    // which stacked two Full Screen buttons (and grips) on one
    // editor. Keep only the last bar/grip per editor host - the
    // one inside the rich editor - and remove earlier duplicates.
    document.querySelectorAll('.zenx-big-editor-host').forEach(function(h){
      var bars=h.querySelectorAll('.zenx-editor-maxbar');
      for(var i=0;i<bars.length-1;i++)bars[i].remove();
      var grips=h.querySelectorAll('.zenx-editor-grip');
      for(var j=0;j<grips.length-1;j++)grips[j].remove();
    });
    var editors=document.querySelectorAll(
      '.ck-editor,.tox-tinymce,.mce-tinymce,'
      +'textarea[name*="description" i],textarea[name*="content" i],'
      +'textarea[name*="html" i]');
    editors.forEach(function(ed){
      if(ed.dataset.zenxBig)return;
      // Skip tiny/hidden helper textareas CKEditor replaced.
      if(ed.tagName==='TEXTAREA'&&ed.style.display==='none')return;
      // One button per editor: never tag the underlying textarea
      // when a rich editor already sits in the same field wrapper;
      // the rich editor gets the single Full Screen button.
      if(ed.tagName==='TEXTAREA'&&ed.parentElement&&
         ed.parentElement.querySelector('.ck-editor,.tox-tinymce,.mce-tinymce'))return;
      // Guard: an editor already carrying a max bar gets no second.
      if(ed.querySelector&&ed.querySelector(':scope > .zenx-editor-maxbar'))return;
      ed.dataset.zenxBig='1';
      var row=ed.closest('.form-group')||ed.parentElement;
      if(row)row.classList.add('zenx-big-editor');
      var col=ed.parentElement;
      if(col)col.classList.add('zenx-big-editor-col');
      ed.classList.add('zenx-big-editor-box');
      // Restore remembered size.
      try{
        var saved=JSON.parse(localStorage.getItem('zenxEditorSize')||'null');
        if(saved&&saved.h){
          var hh=Math.max(180,Math.min(saved.h,window.innerHeight-170));
          var surf=ed.querySelector('.ck-editor__editable,.ck-source-editing-area textarea,.tox-edit-area');
          if(surf){surf.style.height=hh+'px';surf.style.maxHeight=hh+'px';}
          if(ed.tagName==='TEXTAREA'){ed.style.height=hh+'px';ed.style.maxHeight=hh+'px';}
          if(saved.w)ed.style.width=saved.w+'px';
        }
      }catch(e){}
      // Drag grip.
      var host=col||ed.parentElement;
      if(!host)return;
      host.classList.add('zenx-big-editor-host');
      var grip=document.createElement('div');
      grip.className='zenx-editor-grip';
      grip.title='Drag to resize the editor';
      grip.setAttribute('aria-hidden','true');
      host.appendChild(grip);
      // Editor maximize (CKEditor 4 style): button ON the editor
      // itself, in a header strip at the top of the editor.
      // Clicking expands THIS editor (toolbar + editable) to fill
      // the viewport; Restore or Esc returns it. Not page
      // fullscreen - the form around it is untouched.
      var maxTarget=(ed.tagName==='TEXTAREA')?host:ed;
      var maxBar=document.createElement('div');
      maxBar.className='zenx-editor-maxbar';
      var maxBtn=document.createElement('button');
      maxBtn.type='button';maxBtn.className='zenx-editor-max-btn';
      maxBtn.textContent='\u26f6 Full Screen';
      maxBtn.title='Make this editor full screen (Esc to restore)';
      maxBtn.setAttribute('aria-pressed','false');
      maxBar.appendChild(maxBtn);
      if(ed.tagName==='TEXTAREA'){host.insertBefore(maxBar,ed);}
      else{ed.insertBefore(maxBar,ed.firstChild);}
      function setMax(on){
        document.querySelectorAll('.zenx-editor-maximized').forEach(function(o){
          if(o!==maxTarget){
            o.classList.remove('zenx-editor-maximized');
            var ob=o.querySelector('.zenx-editor-max-btn');
            if(ob){ob.textContent='\u26f6 Full Screen';ob.setAttribute('aria-pressed','false');}
          }
        });
        maxTarget.classList.toggle('zenx-editor-maximized',on);
        document.body.classList.toggle('zenx-editor-max-open',on);
        maxBtn.textContent=on?'\u26f6 Restore':'\u26f6 Full Screen';
        maxBtn.title=on?'Restore the editor (Esc)':'Make this editor full screen (Esc to restore)';
        maxBtn.setAttribute('aria-pressed',on?'true':'false');
        var surf2=ed.querySelector('.ck-editor__editable,.ck-source-editing-area textarea');
        if(surf2&&surf2.focus)surf2.focus();
      }
      maxBtn.addEventListener('click',function(){
        setMax(!maxTarget.classList.contains('zenx-editor-maximized'));
      });
      document.addEventListener('keydown',function(ev){
        if(ev.key==='Escape'&&maxTarget.classList.contains('zenx-editor-maximized')){
          setMax(false);
        }
      });
      grip.addEventListener('pointerdown',function(ev){
        ev.preventDefault();ev.stopPropagation();
        grip.setPointerCapture(ev.pointerId);
        var surf=ed.querySelector('.ck-editor__editable,.ck-source-editing-area textarea,.tox-edit-area');
        var startX=ev.clientX,startY=ev.clientY;
        var startW=ed.getBoundingClientRect().width;
        var startH=(surf?surf.getBoundingClientRect().height
          :ed.getBoundingClientRect().height);
        function move(e2){
          var w=Math.max(320,startW+(e2.clientX-startX));
          var h=Math.max(180,Math.min(startH+(e2.clientY-startY),window.innerHeight-140));
          ed.style.width=w+'px';ed.style.maxWidth='100%';
          if(surf){surf.style.height=h+'px';surf.style.minHeight='0';surf.style.maxHeight=h+'px';}
          if(ed.tagName==='TEXTAREA'){ed.style.height=h+'px';ed.style.maxHeight=h+'px';}
          grip.dataset.w=Math.round(w);grip.dataset.h=Math.round(h);
        }
        function up(){
          grip.removeEventListener('pointermove',move);
          grip.removeEventListener('pointerup',up);
          try{localStorage.setItem('zenxEditorSize',JSON.stringify(
            {w:+grip.dataset.w||null,h:+grip.dataset.h||null}));}catch(e){}
        }
        grip.addEventListener('pointermove',move);
        grip.addEventListener('pointerup',up);
      });
    });
  }
  tag();
  var tries=0;
  var iv=setInterval(function(){tag();if(++tries>20)clearInterval(iv);},400);
  new MutationObserver(function(){tag();})
    .observe(document.body,{childList:true,subtree:true});
})();</script>
JS;
        echo "\n";

        // Generic all-pages polish: responsive table wrappers.
        echo <<<'JS'
<script>(function(){
  document.querySelectorAll('table.table').forEach(function(t){
    if(t.parentNode.classList&&t.parentNode.classList.contains('zenx-table-wrap'))return;
    if(t.closest('.dashboard-wrapper'))return;
    var w=document.createElement('div');w.className='zenx-table-wrap';
    t.parentNode.insertBefore(w,t);w.appendChild(t);
  });
})();</script>
JS;
        echo "\n";

        // Reveal now on non-dashboard pages: layout + page polish are
        // done, and the dashboard block below is skipped for them, so
        // there is nothing left to wait for. (Dashboard keeps the
        // final reveal, after its cards/panels are inserted.)
        if (!in_array($cmdEarly, ['', 'index', 'home'], true)) {
            echo '<script>requestAnimationFrame(function(){'
                . 'document.documentElement.classList.remove("zenx-pending");});</script>' . "\n";
        }

        // Dashboard cards: admin home only (no cmd, or cmd=index/home).
        $cmd = is_string($_GET['cmd'] ?? null) ? $_GET['cmd'] : '';
        if (in_array($cmd, ['', 'index', 'home'], true)) {
            // Tag the stock KPI row (CSS hides it while cards are on -
            // it duplicates them) and title the sales chart panel.
            echo '<script>(function(){'
                . 'document.querySelectorAll(".dashboard-wrapper .kpi-card").forEach(function(k){'
                . 'var r=k.closest(".row");if(r)r.classList.add("zenx-stock-kpi");});'
                . 'var sw=document.querySelector(".sales-report-widget");'
                . 'if(sw&&!sw.querySelector(".zenx-widget-title")){'
                . 'var t=document.createElement("div");t.className="zenx-widget-title";'
                . 't.textContent="Sales";sw.insertBefore(t,sw.firstChild);}'
                // Top Sellers badge shows raw float qty (567.2999... Sold); round it.
                . 'document.querySelectorAll(".most-popular-item .badge").forEach(function(b){'
                . 'var m=b.textContent.match(/([0-9]+(?:\.[0-9]+)?)/);if(!m)return;'
                . 'var n=Math.round(parseFloat(m[1]));'
                . 'b.textContent=b.textContent.replace(m[1],n.toLocaleString());});'
                . '})();</script>' . "\n";
        }
        if (!empty($prefs['cards']) && in_array($cmd, ['', 'index', 'home'], true)) {
            $d = ZenxAdminSkinManager::dashboardData();
            $cur = ZenxAdminSkinManager::currencySymbol();
            // Stock KPI bars are hidden in the zenX layout, so today
            // numbers live here.
            // Clickable tiles (v1.0.17): each card links to the page
            // behind its number - orders list (newest first, so
            // today's are on top), the sales report for the same
            // period, customers (newest first), low-stock report.
            // A tile whose destination page is not installed (no
            // filename constant) stays a plain card, never a dead
            // link. zen_href_link() output is already escaped.
            // A tile link is only offered when this admin's
            // profile may open that page (v1.0.41).
            $cardLink = function ($const, $params = '') {
                return defined($const) && function_exists('zen_href_link')
                    && ZenxAdminSkinManager::canViewAdminPageConstant($const)
                    ? zen_href_link(constant($const), $params) : '';
            };
            $perm = $d['permissions'] ?? ZenxAdminSkinManager::dashboardPermissions();
            // zenX Sales Report (with its period presets) when
            // installed; otherwise Zen Cart's own sales report,
            // FILENAME_STATS_SALES_REPORT_GRAPHS, then the legacy
            // add-on name - so the sales tiles are links on a stock
            // store too, not plain cards (v1.0.42). Each candidate
            // is still permission-checked by $cardLink.
            $salesToday = $cardLink('FILENAME_ZENX_SALES_REPORT', 'preset=today')
                ?: $cardLink('FILENAME_STATS_SALES_REPORT_GRAPHS')
                ?: $cardLink('FILENAME_STATS_SALES_REPORT');
            $salesWeek = $cardLink('FILENAME_ZENX_SALES_REPORT',
                'preset=custom&from=' . date('Y-m-d', strtotime('-7 days')) .
                '&to=' . date('Y-m-d'))
                ?: $cardLink('FILENAME_STATS_SALES_REPORT_GRAPHS')
                ?: $cardLink('FILENAME_STATS_SALES_REPORT');
            // Only the cards this admin's profile may see (v1.0.41):
            // orders/sales/customers/low-stock figures are gated by
            // the matching page permission, superusers see all.
            $cards = [];
            if (!empty($perm['orders'])) {
                $cards[] = ['Orders today', (string)$d['orders_today'],
                    $cardLink('FILENAME_ORDERS'), 'Open orders'];
            }
            if (!empty($perm['sales'])) {
                $cards[] = ['Sales today', $cur . number_format($d['sales_today'], 2),
                    $salesToday, "Open today's sales report"];
            }
            if (!empty($perm['customers'])) {
                $cards[] = ['New customers today', (string)$d['customers_today'],
                    $cardLink('FILENAME_CUSTOMERS'), 'Open customers, newest first'];
            }
            if (!empty($perm['orders'])) {
                $cards[] = ['Orders (7 days)', (string)$d['orders_week'],
                    $cardLink('FILENAME_ORDERS'), 'Open orders'];
            }
            if (!empty($perm['sales'])) {
                $cards[] = ['Sales (7 days)', $cur . number_format($d['sales_week'], 2),
                    $salesWeek, 'Open sales report for the last 7 days'];
            }
            if (!empty($perm['low_stock'])) {
                $lowStockLink = $cardLink('FILENAME_STATS_PRODUCTS_LOWSTOCK');
                $cards[] = ['Low stock (1-5)', (string)$d['low_stock'],
                    $lowStockLink !== '' ? $lowStockLink
                        : $cardLink('FILENAME_CATEGORY_PRODUCT_LISTING'),
                    $lowStockLink !== '' ? 'Open low stock report'
                        : 'Open Categories / Products'];
            }
            $html = $cards === [] ? '' : '<div class="zenx-cards">';
            foreach ($cards as $c) {
                $inner = '<div class="zenx-card-value">' .
                    htmlspecialchars($c[1], ENT_QUOTES) . '</div><div class="zenx-card-label">' .
                    htmlspecialchars($c[0], ENT_QUOTES) . '</div>';
                $html .= $c[2] !== ''
                    ? '<a class="zenx-card zenx-card-link" href="' . $c[2] .
                        '" title="' . htmlspecialchars($c[3], ENT_QUOTES) .
                        '" aria-label="' . htmlspecialchars($c[0] . ': ' . $c[1] . '. ' . $c[3], ENT_QUOTES) .
                        '">' . $inner . '</a>'
                    : '<div class="zenx-card">' . $inner . '</div>';
            }
            if ($cards !== []) {
                $html .= '</div>';
            }
            if (!empty($perm['orders']) && empty($prefs['stock_widgets']) && !empty($d['recent'])) {
                $html .= '<div class="zenx-recent"><strong>Recent orders</strong><ul>';
                foreach ($d['recent'] as $o) {
                    $html .= '<li>#' . (int)$o['orders_id'] . ' - ' .
                        htmlspecialchars((string)$o['customers_name'], ENT_QUOTES) . ' - ' .
                        htmlspecialchars($cur, ENT_QUOTES) .
                        number_format((float)$o['order_total'], 2) . ' - ' .
                        htmlspecialchars((string)$o['date_purchased'], ENT_QUOTES) . '</li>';
                }
                $html .= '</ul></div>';
            }
            if ($html === '') {
                // No card this admin may see: emit nothing.
            } else {
            // Insert BELOW the header, at the top of the dashboard content.
            // Never use the first .container-fluid: that is inside the
            // fixed-top navbar, so cards there expand the header into a
            // huge block and overlap the search boxes. The admin home
            // content wrapper is .dashboard-wrapper (index_dashboard.php).
            echo '<script>(function(){'
                . 'document.querySelectorAll(".dashboard-wrapper .kpi-card").forEach(function(k){'
                . 'var r=k.closest(".row");if(r)r.classList.add("zenx-stock-kpi");});'
                . 'var sw=document.querySelector(".sales-report-widget");'
                . 'if(sw&&!sw.querySelector(".zenx-widget-title")){'
                . 'var t=document.createElement("div");t.className="zenx-widget-title";'
                . 't.textContent="Sales";sw.insertBefore(t,sw.firstChild);}'
                . 'if(document.getElementById("zenx-dashboard-cards"))return;'
                . 'var d=document.createElement("div");d.id="zenx-dashboard-cards";'
                . 'd.className="zenx-dashboard";d.innerHTML=' . json_encode($html, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';'
                . 'var t=document.querySelector(".dashboard-wrapper");'
                . 'if(t){t.insertBefore(d,t.firstChild);return;}'
                // Zen Cart 2.x: full width, above the three widget columns.
                . 'var one=document.getElementById("colone");'
                . 'if(one){d.classList.add("col-xs-12");one.parentNode.insertBefore(d,one);return;}'
                . 'var nav=document.querySelector("nav.main-tier")'
                . '||document.querySelector(".navbar-fixed-top");'
                . 'if(nav&&nav.parentNode){d.classList.add("container-fluid");'
                . 'nav.parentNode.insertBefore(d,nav.nextSibling);}'
                . '})();</script>' . "\n";
            }
        }
        // Optional panels filling the blank middle of the dashboard.
        // Each widget is choosable per-admin; style cards/list/compact.
        // Independent of the dashboard cards above: panels show when
        // this admin has them on, whether or not cards are on.
        if (!empty($prefs['panels']) && in_array($cmd, ['', 'index', 'home'], true)) {
            $w = ZenxAdminSkinManager::cleanWidgets($prefs['widgets'] ?? null);
            if (in_array(1, $w, true)) {
                $panels = ZenxAdminSkinManager::dashboardPanels();
                $cur = ZenxAdminSkinManager::currencySymbol();
                $money = function ($cents) use ($cur) {
                    return htmlspecialchars($cur, ENT_QUOTES) . number_format(((int)$cents) / 100, 2);
                };
                $esc = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES); };
                // Panel / quick links only to pages this admin's
                // profile may open (v1.0.41) - this also filters
                // the Quick links panel per link.
                $link = function ($const, $params = '') {
                    return defined($const) && function_exists('zen_href_link')
                        && ZenxAdminSkinManager::canViewAdminPageConstant($const)
                        ? zen_href_link(constant($const), $params) : '';
                };
                $perm = $panels['permissions'] ?? ZenxAdminSkinManager::dashboardPermissions();
                $html = '';
                if (!empty($w['tax']) && !empty($perm['tax']) && !empty($panels['tax'])) {
                    $t = $panels['tax'];
                    // Zen Books when it holds the figures; otherwise
                    // Zen Cart's own sales report (v1.0.42).
                    $href = !empty($t['has_books']) ? $link('FILENAME_ZENX_CHECKS')
                        : ($link('FILENAME_STATS_SALES_REPORT_GRAPHS')
                           ?: $link('FILENAME_STATS_SALES_REPORT'));
                    $hrefLabel = !empty($t['has_books'])
                        ? 'Open zenX Zen Books' : 'Open sales report';
                    $html .= '<section class="zenx-panel"><h3>Sales tax to set aside</h3>'
                        . '<div class="zenx-panel-big">' . $money($t['to_set_aside_cents']) . '</div>'
                        . '<ul class="zenx-panel-rows">'
                        . '<li><span>This week</span><strong>' . $money($t['week_cents']) . '</strong></li>'
                        . '<li><span>This month (' . (int)$t['month_n'] . ' orders)</span><strong>' . $money($t['month_cents']) . '</strong></li>';
                    if ($t['recorded_cents'] !== null) {
                        $html .= '<li><span>Transferred / paid</span><strong>' . $money($t['recorded_cents']) . '</strong></li>';
                    }
                    $html .= '</ul>'
                        . ($href !== '' ? '<a class="zenx-panel-link" href="' . $esc($href) . '">' . $esc($hrefLabel) . '</a>' : '')
                        . '</section>';
                }
                if (!empty($w['house_credit']) && !empty($perm['house_credit']) && !empty($panels['house_credit'])) {
                    $hc = $panels['house_credit'];
                    $href = $link('FILENAME_ZENX_HOUSE_CREDIT');
                    $html .= '<section class="zenx-panel"><h3>House credit owed</h3>'
                        . '<div class="zenx-panel-big">' . $money($hc['total_cents']) . '</div>';
                    if (!empty($hc['rows'])) {
                        $html .= '<ul class="zenx-panel-rows">';
                        foreach ($hc['rows'] as $r) {
                            $near = $r['limit_cents'] > 0 && $r['balance_cents'] >= $r['limit_cents'] * 0.9;
                            $html .= '<li><span>' . $esc($r['name'] !== '' ? $r['name'] : ('Customer #' . $r['customers_id']))
                                . ($r['status'] !== 'active' ? ' (' . $esc($r['status']) . ')' : '')
                                . '</span><strong class="' . ($near ? 'zenx-warn' : '') . '">'
                                . $money($r['balance_cents']) . ' / ' . $money($r['limit_cents']) . '</strong></li>';
                        }
                        $html .= '</ul>';
                    } else {
                        $html .= '<p class="zenx-panel-note">No balances owed. ' . (int)$hc['active_n'] . ' active account(s).</p>';
                    }
                    $html .= ($href !== '' ? '<a class="zenx-panel-link" href="' . $esc($href) . '">House Credit accounts</a>' : '')
                        . '</section>';
                }
                if (!empty($w['low_stock']) && !empty($perm['low_stock'])) {
                    // Low-stock report, or the Categories/Products
                    // list for a profile that may open that instead
                    // of the report (v1.0.42).
                    $href = $link('FILENAME_STATS_PRODUCTS_LOWSTOCK');
                    $hrefLabel = 'Low stock report';
                    if ($href === '') {
                        $href = $link('FILENAME_CATEGORY_PRODUCT_LISTING');
                        $hrefLabel = 'Categories / Products';
                    }
                    $html .= '<section class="zenx-panel"><h3>Low stock (1-5)</h3>';
                    if (!empty($panels['low_stock'])) {
                        $html .= '<ul class="zenx-panel-rows">';
                        foreach ($panels['low_stock'] as $r) {
                            $name = trim((string)($r['products_name'] ?? ''));
                            if ($name === '') $name = (string)($r['products_model'] ?? ('#' . (int)$r['products_id']));
                            $html .= '<li><span>' . $esc($name)
                                . (!empty($r['products_model']) ? ' <small>' . $esc($r['products_model']) . '</small>' : '')
                                . '</span><strong class="zenx-warn">' . (int)$r['products_quantity'] . ' left</strong></li>';
                        }
                        $html .= '</ul>';
                    } else {
                        $html .= '<p class="zenx-panel-note">Nothing low right now.</p>';
                    }
                    $html .= ($href !== '' ? '<a class="zenx-panel-link" href="' . $esc($href) . '">' . $esc($hrefLabel) . '</a>' : '')
                        . '</section>';
                }
                if (!empty($w['recent_customers']) && !empty($perm['customers']) && !empty($panels['recent_customers'])) {
                    $html .= '<section class="zenx-panel"><h3>Recent customers</h3><ul class="zenx-panel-rows">';
                    foreach ($panels['recent_customers'] as $r) {
                        $href = $link('FILENAME_CUSTOMERS', 'cID=' . (int)$r['customers_id'] . '&action=edit');
                        $name = trim(($r['customers_firstname'] ?? '') . ' ' . ($r['customers_lastname'] ?? ''));
                        $html .= '<li><span>'
                            . ($href !== '' ? '<a href="' . $esc($href) . '">' . $esc($name) . '</a>' : $esc($name))
                            . ' <small>' . $esc($r['customers_email_address'] ?? '') . '</small></span>'
                            . '<strong>' . $esc(substr((string)($r['created'] ?? ''), 0, 10)) . '</strong></li>';
                    }
                    $html .= '</ul></section>';
                }
                if (!empty($w['quick_links'])) {
                    $links = [
                        ['Orders', 'FILENAME_ORDERS'], ['Customers', 'FILENAME_CUSTOMERS'],
                        // The category/product LIST is
                        // FILENAME_CATEGORY_PRODUCT_LISTING (Catalog >
                        // Categories/Products). FILENAME_CATEGORIES
                        // is the single-category edit page and renders
                        // an empty page with no action (v1.0.42).
                        // $link() permission-checks the same constant,
                        // so the link follows the listing page grant.
                        ['Categories / Products', 'FILENAME_CATEGORY_PRODUCT_LISTING'],
                        ['zenX Zen Books', 'FILENAME_ZENX_CHECKS'],
                        ['House Credit', 'FILENAME_ZENX_HOUSE_CREDIT'],
                        ['Time Clock', 'FILENAME_ZENX_TIME_CLOCK'],
                        ['zenX Admin settings', 'FILENAME_ZENX_ADMIN_SKIN'],
                    ];
                    $items = '';
                    foreach ($links as $l) {
                        $href = $link($l[1]);
                        if ($href !== '') {
                            $items .= '<a class="zenx-quick-link" href="' . $esc($href) . '">' . $esc($l[0]) . '</a>';
                        }
                    }
                    if ($items !== '') {
                        $html .= '<section class="zenx-panel"><h3>Quick links</h3>'
                            . '<div class="zenx-quick-links">' . $items . '</div></section>';
                    }
                }
                if ($html !== '') {
                    $style = in_array($prefs['panel_style'] ?? '', ['cards','list','compact'], true)
                        ? $prefs['panel_style'] : 'cards';
                    $wrap = '<div class="zenx-panels zenx-panels-' . $style . '">' . $html . '</div>';
                    // Insert into the blank middle: after the main dashboard
                    // zone (recent orders / top sellers), before bottom
                    // widgets. Fall back to after the zenX cards.
                    echo '<script>(function(){'
                        . 'if(document.getElementById("zenx-dashboard-panels"))return;'
                        . 'var d=document.createElement("div");d.id="zenx-dashboard-panels";'
                        . 'd.className="zenx-dashboard";d.innerHTML=' . json_encode($wrap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';'
                        // Zen Cart 2.x: full width, below the widget columns.
                        . 'var three=document.getElementById("colthree");'
                        . 'if(three){d.classList.add("col-xs-12");d.style.clear="both";three.parentNode.insertBefore(d,three.nextSibling);return;}'
                        . 'var lists=document.querySelectorAll(".dashboard-wrapper .sortable-list");'
                        . 'if(lists.length&&lists[0].parentNode){lists[0].parentNode.insertBefore(d,lists[0].nextSibling);return;}'
                        . 'var cards=document.getElementById("zenx-dashboard-cards");'
                        . 'if(cards&&cards.parentNode){cards.parentNode.insertBefore(d,cards.nextSibling);return;}'
                        . 'var t=document.querySelector(".dashboard-wrapper");'
                        . 'if(t)t.appendChild(d);'
                        . '})();</script>' . "\n";
                }
            }
        }

        // Icon buttons (v1.0.16): clean inline-SVG icons (currentColor,
        // so light/dark/topbar themes all follow the text colour) on
        // the sidebar sections, topbar links, common action buttons,
        // dashboard cards/panels/quick links, product section nav and
        // settings/plugin tabs. Pure decoration: aria-hidden, the
        // visible label text is untouched, links/forms submit exactly
        // as before, and anything that already carries an icon
        // (Font Awesome / svg / img) is left alone. Runs last, before
        // the reveal, so dashboard/product markup exists already.
        echo <<<'JS'
<script>(function(){
  if(window.__zenxIcons)return;window.__zenxIcons=1;
  var P={
    home:'<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/>',
    sliders:'<path d="M4 7h9M17 7h3M4 12h3M11 12h9M4 17h11M19 17h1"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="12" r="2"/><circle cx="17" cy="17" r="2"/>',
    box:'<path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
    grid:'<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    users:'<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.2 3.4-5 6.5-5s5.7 1.8 6.5 5"/><path d="M16 5.2a3.5 3.5 0 0 1 0 5.9M18.5 15.4c1.6.7 2.7 2.2 3.1 4.6"/>',
    cart:'<circle cx="9" cy="20" r="1.6"/><circle cx="17" cy="20" r="1.6"/><path d="M2.5 3h2l2.6 12.5a1.5 1.5 0 0 0 1.5 1.2h7.9a1.5 1.5 0 0 0 1.5-1.2L20 7H6"/>',
    chart:'<path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/>',
    wrench:'<path d="M14.7 6.3a4.5 4.5 0 0 0-6 6L3 18l3 3 5.7-5.7a4.5 4.5 0 0 0 6-6L14 13l-3-3z"/>',
    globe:'<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.7 3.8 9S14.5 18.4 12 21c-2.5-2.6-3.8-5.7-3.8-9S9.5 5.6 12 3z"/>',
    percent:'<path d="M19 5 5 19"/><circle cx="7" cy="7" r="2.6"/><circle cx="17" cy="17" r="2.6"/>',
    gift:'<rect x="3" y="8" width="18" height="4"/><path d="M5 12v9h14v-9M12 8v13M12 8s-4.5.2-4.5-2.3C7.5 3.4 12 3.8 12 8zM12 8s4.5.2 4.5-2.3C16.5 3.4 12 3.8 12 8z"/>',
    shield:'<path d="M12 3l7 2.5V11c0 4.8-3 8.4-7 10-4-1.6-7-5.2-7-10V5.5z"/><path d="m9 11.5 2.2 2.2L15.5 9.5"/>',
    layers:'<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>',
    book:'<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/>',
    clock:'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
    card:'<rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M2.5 10h19"/>',
    tag:'<path d="M12 2H2v10l9.3 9.3a2 2 0 0 0 2.8 0l7.2-7.2a2 2 0 0 0 0-2.8z"/><circle cx="7" cy="7" r="1.6"/>',
    eye:'<path d="M2 12s3.5-6.5 10-6.5S22 12 22 12s-3.5 6.5-10 6.5S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    pencil:'<path d="M17 3a2.8 2.8 0 1 1 4 4L8 20l-5 1 1-5z"/>',
    trash:'<path d="M3 6h18M8 6V4h8v2M6 6l1 15h10l1-15M10 11v6M14 11v6"/>',
    plus:'<path d="M12 5v14M5 12h14"/>',
    check:'<path d="m4 12.5 5 5L20 6.5"/>',
    x:'<path d="M6 6l12 12M18 6 6 18"/>',
    search:'<circle cx="11" cy="11" r="7"/><path d="m20.5 20.5-4.8-4.8"/>',
    copy:'<rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
    move:'<path d="M12 2v20M2 12h20M12 2l-3 3M12 2l3 3M12 22l-3-3M12 22l3-3M2 12l3-3M2 12l3 3M22 12l-3-3M22 12l-3 3"/>',
    printer:'<path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 14h12v7H6z"/>',
    download:'<path d="M12 3v12M6.5 10.5 12 16l5.5-5.5M4 21h16"/>',
    upload:'<path d="M12 15V3M6.5 8.5 12 3l5.5 5.5M4 21h16"/>',
    mail:'<rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
    undo:'<path d="M8 5 4 9l4 4"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/>',
    pause:'<path d="M9 5v14M15 5v14"/>',
    refresh:'<path d="M20 12a8 8 0 1 1-2.3-5.6M20 3v4h-4"/>',
    back:'<path d="M19 12H5M11 6l-6 6 6 6"/>',
    dollar:'<path d="M12 2v20M16.5 6.5c-.8-1-2.4-1.5-4.5-1.5-2.8 0-4.5 1.4-4.5 3.2 0 4.4 9.3 2.4 9.3 6.6 0 1.9-2 3.2-4.8 3.2-2.2 0-4-.8-4.8-2"/>',
    image:'<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.8"/><path d="m4 18 5-5 3.5 3.5L16 13l4 4"/>',
    file:'<path d="M6 2h8l5 5v15H6z"/><path d="M14 2v5h5M9 13h6M9 17h6"/>',
    truck:'<path d="M2 6h12v11H2zM14 10h4l3.5 3.5V17H14"/><circle cx="6.5" cy="18.5" r="1.8"/><circle cx="17" cy="18.5" r="1.8"/>',
    star:'<path d="m12 3 2.7 5.6 6.1.8-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1L3.2 9.4l6.1-.8z"/>',
    lock:'<rect x="4.5" y="11" width="15" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
    logout:'<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
    store:'<path d="M4 7 5.5 3h13L20 7M4 7v13h16V7M4 7h16M9.5 20v-6h5v6"/>',
    palette:'<circle cx="12" cy="12" r="9"/><circle cx="8" cy="9" r="1.3"/><circle cx="12" cy="7" r="1.3"/><circle cx="16" cy="9.5" r="1.3"/><path d="M12 21c4 0 4-3 1.5-3.5C11 17 12 21 12 21z"/>',
    layout:'<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/>',
    expand:'<path d="m6 9 6 6 6-6"/>',
    collapse:'<path d="m6 15 6-6 6 6"/>',
    save:'<path d="M5 3h11l5 5v13H5z"/><path d="M8 3v5h8V3M8 21v-7h8v7"/>',
    alert:'<path d="M12 3 2.5 20h19z"/><path d="M12 10v4.5M12 17.5h.01"/>',
    calendar:'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    zap:'<path d="M13 2 4 14h6l-1 8 9-12h-6z"/>',
    monitor:'<rect x="2.5" y="4" width="19" height="13" rx="2"/><path d="M9 21h6M12 17v4"/>',
    filter:'<path d="M3 5h18l-7 8v5l-4 2v-7z"/>',
    settings:'<circle cx="12" cy="12" r="3.2"/><path d="M12 2.8v3M12 18.2v3M2.8 12h3M18.2 12h3M5.5 5.5l2.1 2.1M16.4 16.4l2.1 2.1M18.5 5.5l-2.1 2.1M7.6 16.4l-2.1 2.1"/>'
  };
  function ico(name,cls){
    if(!P[name])return null;
    var sp=document.createElement('span');
    sp.className='zenx-ico'+(cls?' '+cls:'');sp.setAttribute('aria-hidden','true');
    sp.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false">'+P[name]+'</svg>';
    return sp;
  }
  function clean(el){return (el.textContent||'').replace(/\s+/g,' ').trim();}
  function hasIcon(el){return !!el.querySelector(':scope > .zenx-ico, :scope > i.fa, :scope > svg, :scope > img');}
  function add(el,name,cls){
    if(!el||!name||el.getAttribute('data-zenx-iconed')||hasIcon(el))return false;
    var i=ico(name,cls);if(!i)return false;
    el.insertBefore(i,el.firstChild);el.setAttribute('data-zenx-iconed',name);
    el.classList.add('zenx-has-ico');return true;
  }
  // Section / page word -> icon. First match wins, most specific first.
  var WORDS=[
    [/zen books|books|checks|ledger/,'book'],[/house credit/,'card'],
    [/time clock|clock|payroll|hours/,'clock'],[/fraud|security|access|admin|profile|permission|login/,'shield'],
    [/quote/,'file'],[/pos|register|checkout/,'monitor'],[/shipping|label|freight|delivery/,'truck'],
    [/favorite/,'star'],[/review|rating/,'star'],[/newsletter|mail|email|contact/,'mail'],
    [/backup|archive/,'download'],[/seo|search console/,'search'],
    [/template|theme|appearance|colou?r/,'palette'],[/layout|design/,'layout'],
    [/store manager|storefront|store\b|shop/,'store'],[/inventory|stock/,'box'],
    [/payment|paypal|authori[sz]e|card/,'card'],[/tax/,'percent'],
    [/gift|coupon|voucher|discount/,'gift'],[/locali[sz]ation|language|currenc|countr|zone/,'globe'],
    [/sales|revenue|income/,'dollar'],
    [/report|statistic|analytics/,'chart'],[/order/,'cart'],
    [/customer|user|account/,'users'],[/catalog|product|categor|manufactur|attribute|option/,'box'],
    [/module|plugin|extension/,'grid'],[/configuration|settings|config/,'sliders'],
    [/tool|utilit|maintenance/,'wrench'],[/extra|content|page|ez-?page|banner|news/,'layers'],
    [/dashboard|home/,'home'],[/calendar|schedule|date/,'calendar'],
    [/image|photo|media|gallery/,'image'],[/price|pricing|cost|money/,'dollar'],
    [/quick link/,'zap'],[/low stock/,'alert'],[/recent/,'clock']
  ];
  function wordIcon(text){
    var t=' '+String(text||'').toLowerCase()+' ';
    for(var i=0;i<WORDS.length;i++){if(WORDS[i][0].test(t))return WORDS[i][1];}
    return null;
  }
  // Sidebar top-level sections: icon + wrapped label, tooltip for the
  // collapsed icon rail.
  document.querySelectorAll('#zenx-sidebar .navbar-nav > li > a').forEach(function(a){
    var label=clean(a);
    Array.prototype.slice.call(a.childNodes).forEach(function(n){
      if(n.nodeType===3&&n.textContent.trim()){
        var sp=document.createElement('span');sp.className='zenx-nav-label';
        sp.textContent=n.textContent.trim();a.replaceChild(sp,n);
      }
    });
    add(a,wordIcon(label)||'grid','zenx-nav-ico');
    // Favorites count rides on the star icon's corner (v1.0.39),
    // not as a pill after the label: collapsed, the label is gone
    // and the pill floated beside the rail, clipped and unaligned.
    // Moving the node into the icon chip keeps it glued to the
    // corner expanded, collapsed, right/top/bottom and mobile.
    // render() re-queries the count inside the <li>, so pin/unpin
    // updates still find it. Skin off = no icon, pill stays inline.
    var favCount=a.querySelector(':scope > .zenx-fav-count');
    var navIco=a.querySelector(':scope > .zenx-nav-ico');
    if(favCount&&navIco)navIco.appendChild(favCount);
    if(label){a.title=label;a.setAttribute('aria-label',label);}
  });
  // Topbar links (storefront / logoff / account etc.).
  document.querySelectorAll('.top-tier .navbar-nav > li > a').forEach(function(a){
    var t=clean(a).toLowerCase();
    var name=/log ?off|log ?out|sign out/.test(t)?'logout':
      /store|shop|catalog/.test(t)?'store':
      /account|profile|admin/.test(t)?'users':wordIcon(t);
    if(name)add(a,name);
    if(clean(a)&&!a.title)a.title=clean(a);
  });
  // Dashboard cards, panel headings, quick links.
  document.querySelectorAll('.zenx-card').forEach(function(card){
    var lab=card.querySelector('.zenx-card-label');
    var name=lab?wordIcon(lab.textContent):null;
    if(/low stock/.test(lab?lab.textContent.toLowerCase():''))name='alert';
    if(name)add(card,name,'zenx-card-ico');
  });
  document.querySelectorAll('.zenx-panel > h3').forEach(function(h){add(h,wordIcon(h.textContent));});
  document.querySelectorAll('.zenx-quick-link,.zenx-panel-link').forEach(function(a){
    add(a,wordIcon(a.textContent)||'zap');
  });
  // Product-edit section nav + settings/plugin tabs.
  document.querySelectorAll('.zenx-prod-nav button').forEach(function(b){
    var t=clean(b).toLowerCase();
    var name=/basic/.test(t)?'file':/pricing/.test(t)?'dollar':
      /inventory/.test(t)?'box':/description/.test(t)?'pencil':
      /image/.test(t)?'image':/shipping/.test(t)?'truck':'layers';
    add(b,name);
  });
  document.querySelectorAll('.zas-tabs button, .nav-tabs > li > a, [role="tab"]').forEach(function(el){
    add(el,wordIcon(clean(el)));
  });
  // Common action buttons. Short labels only, known verbs only, so
  // long plugin buttons and icon-only table actions stay untouched.
  var VERBS=[
    [/^(save)/,'save'],
    [/^(update|apply|submit|record|post|confirm|approve|clear it|it'?s legit|enable|activate|install|ok\b|yes\b|done)/,'check'],
    [/^(cancel|close|discard|no\b)/,'x'],
    [/^(delete|remove|uninstall|purge|void)/,'trash'],
    [/^(edit|modify|change|rename)/,'pencil'],
    [/^(insert|add|new|create|register)/,'plus'],
    [/^(search|find|lookup|look up|filter)/,'search'],
    [/^(preview|view|show|open|details|inspect)/,'eye'],
    [/^(copy|duplicate|clone)/,'copy'],
    [/^(move|reorder)/,'move'],
    [/^(print|invoice|packing)/,'printer'],
    [/^(download|export)/,'download'],
    [/^(upload|import)/,'upload'],
    [/^(send|email|mail|notify)/,'mail'],
    [/^(refund|return|undo|revert|restore)/,'undo'],
    [/^(hold|pause|suspend)/,'pause'],
    [/^(refresh|reload|retry|re-?score|recheck|check again|sync)/,'refresh'],
    [/^(back|previous|return to)/,'back'],
    [/^(expand)/,'expand'],
    [/^(collapse)/,'collapse'],
    [/^(log ?in|sign in)/,'lock'],
    [/^(log ?off|log ?out|sign out)/,'logout'],
    [/^(pay|charge|collect)/,'card'],
    [/^(scan)/,'search'],
    [/^(settings|configure|options)/,'settings']
  ];
  document.querySelectorAll('a.btn, button.btn').forEach(function(el){
    if(el.closest('#zenx-sidebar')||el.closest('.top-tier'))return;
    var t=clean(el);
    if(!t||t.length>42)return;
    var low=t.toLowerCase().replace(/^[^a-z]+/,'');
    for(var i=0;i<VERBS.length;i++){
      if(VERBS[i][0].test(low)){add(el,VERBS[i][1]);break;}
    }
  });
})();
</script>
JS;
        echo "\n";

        // Layout finished: release the held page. #zenx-ready ends the
        // head's rel="expect" hold; the class removal covers browsers
        // that use the zenx-pending fallback.
        echo '<div id="zenx-ready" hidden></div>' . "\n";
        echo '<script>requestAnimationFrame(function(){'
            . 'document.documentElement.classList.remove("zenx-pending");});</script>' . "\n";

    }

    /**
     * Zen Books shortcut pill in the admin top header. Only when the
     * Zen Books plugin is installed AND this admin's profile may open
     * its page (check_page); signed-out admins never reach here.
     * Injected at footer into the stock header DOM - no core edits,
     * and it shows even if the per-admin skin is switched off.
     */
    private function zenBooksHeaderButton()
    {
        if (!defined('FILENAME_ZENX_CHECKS') || !function_exists('zen_href_link')
            || !function_exists('check_page')) {
            return;
        }
        if (!check_page(FILENAME_ZENX_CHECKS, '')) {
            return;
        }
        $href = zen_href_link(FILENAME_ZENX_CHECKS);
        $active = (($_GET['cmd'] ?? '') === FILENAME_ZENX_CHECKS);
        echo '<style>'
            . '.top-tier.zenx-has-zen-books-btn .navbar-header{display:flex;align-items:center;min-width:0;}'
            . '.top-tier.zenx-has-zen-books-btn .navbar-brand{flex:0 1 auto;}'
            . '#zenx-zen-books-btn{display:inline-flex;align-items:center;gap:7px;flex:0 0 auto;'
            . 'margin:8px 4px;padding:7px 14px;border-radius:999px;'
            . 'background:linear-gradient(90deg,var(--zenx-accent,#2f80ed),var(--zenx-primary,#1b3a5c));'
            . 'color:#fff!important;font-weight:800;line-height:1.2;white-space:nowrap;'
            . 'text-decoration:none!important;box-shadow:0 3px 10px rgba(0,0,0,.22);'
            . 'transition:transform .15s ease,box-shadow .15s ease;}'
            . '#zenx-zen-books-btn:hover,#zenx-zen-books-btn:focus{transform:translateY(-1px);'
            . 'box-shadow:0 6px 16px rgba(0,0,0,.28);color:#fff!important;}'
            . '#zenx-zen-books-btn.zenx-zen-books-active{outline:2px solid #fff;outline-offset:-4px;}'
            . '@media (max-width:1500px) and (min-width:768px){'
            . '.top-tier.zenx-has-zen-books-btn .navbar-brand{max-width:185px;}}'
            . '@media (max-width:1240px) and (min-width:768px){'
            . '.top-tier.zenx-has-zen-books-btn .navbar-brand{max-width:150px;}}'
            . '@media (max-width:1080px) and (min-width:768px){'
            . '.top-tier.zenx-has-zen-books-btn .navbar-brand{max-width:118px;}}'
            . '@media (max-width:767px){'
            . '.top-tier.zenx-has-zen-books-btn .navbar-header{width:100%;}'
            . '.top-tier.zenx-has-zen-books-btn .navbar-brand{order:1;}'
            . '#zenx-zen-books-btn{order:2;float:none;margin:8px 4px 8px auto;padding:7px 10px;font-size:13px;}'
            . '.top-tier.zenx-has-zen-books-btn .navbar-toggle{order:3;float:none;margin-left:8px;}'
            . '.top-tier.zenx-has-zen-books-btn .navbar-brand{max-width:calc(100vw - 212px)!important;}}'
            . '</style>' . "\n";
        echo '<script>(function(){'
            . 'if(document.getElementById("zenx-zen-books-btn"))return;'
            . 'var nav=document.querySelector(".top-tier");'
            . 'var head=document.querySelector(".top-tier .navbar-header");'
            . 'if(!nav||!head)return;'
            . 'var a=document.createElement("a");a.id="zenx-zen-books-btn";'
            . 'a.href=' . json_encode($href, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';'
            . 'a.title="Open zenX Zen Books";a.setAttribute("aria-label","Open zenX Zen Books");'
            . ($active ? 'a.className="zenx-zen-books-active";a.setAttribute("aria-current","page");' : '')
            . 'a.innerHTML=\'<i class="fa fa-book" aria-hidden="true"></i><span>zenX Zen Books</span>\';'
            . 'head.appendChild(a);nav.classList.add("zenx-has-zen-books-btn");'
            . '})();</script>' . "\n";
    }
    /**
     * Admin search box in the top header + floating Help/Map bubble (v1.0.49, single-row layout v1.0.50, bubble v1.0.51).
     * Works skin on or off (like Favorites / the Zen Books pill),
     * carries its own inline styles, and only ever lists pages the
     * signed-in admin may open (index is permission-filtered in
     * ZenxAdminSkinManager::adminSearchIndex()).
     */
    private function adminSearchBox(): void
    {
        $manager = dirname(__DIR__) . '/ZenxAdminSkinManager.php';
        if (!file_exists($manager)) {
            return;
        }
        require_once $manager;
        $settings = ZenxAdminSkinManager::searchSettings();
        if (empty($settings['enabled']) && empty($settings['map_enabled'])) {
            return;
        }
        $index = !empty($settings['enabled']) ? ZenxAdminSkinManager::adminSearchIndex() : [];
        $json = json_encode($index, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        if ($json === false) {
            $json = '[]';
        }
        $placeholder = htmlspecialchars((string)$settings['placeholder'], ENT_QUOTES, 'UTF-8');
        $max = (int)$settings['max_results'];
        $mapOn = !empty($settings['map_enabled'])
            && defined('FILENAME_ZENX_ADMIN_HELP')
            && ((function_exists('zen_is_superuser') && zen_is_superuser())
                || (function_exists('check_page') && check_page(FILENAME_ZENX_ADMIN_HELP, '')));
        $bubbleOn = $mapOn && !empty($settings['bubble_enabled']);
        $bubblePos = (string)($settings['bubble_position'] ?? 'bottom-right');
        echo '<style>'
            // v1.0.51: single-row header. Search lives in the brand
            // block with a usable minimum width so its placeholder
            // stays readable (Help/Map used to sit inside the
            // search wrapper and squeeze the input to an empty
            // oval; it is now a floating bubble in the bottom
            // corner, above order alerts, draggable, dismissible
            // for the session). Brand ellipsizes, pills
            // stay put, nothing wraps to a second row inside the
            // fixed header or covers the alert banners below it.
            // Narrow widths may wrap, and the script below keeps
            // body padding matched to the real header height.
            . '.top-tier.zenx-has-admin-search .navbar-header{display:flex;align-items:center;flex-wrap:nowrap;min-width:0;gap:2px}'
            . '.top-tier.zenx-has-admin-search .navbar-brand{flex:0 1 auto;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
            . '.top-tier.zenx-has-admin-search .navbar-header>a,.top-tier.zenx-has-admin-search .navbar-header>button{flex:0 0 auto;white-space:nowrap}'
            . '#zenx-admin-search{position:relative;display:flex;align-items:center;flex:1 1 260px;min-width:230px;max-width:340px;margin:6px 8px 6px 0}'
            . '#zenx-admin-search input{flex:1 1 auto;width:100%;min-width:0;padding:7px 12px;border-radius:999px;border:2px solid #2b6cb0;background:#fff;color:#1c2733;font-size:14px;box-sizing:border-box}'
            . '#zenx-admin-search input:focus{outline:3px solid rgba(47,128,237,.45);outline-offset:1px}'
            . 'body.zenx-admin-skin.zenx-dark #zenx-admin-search input{background:#232b36;color:#e2e8f0;border-color:#8fc1f0}'
            . '#zenx-admin-search-results{position:absolute;left:0;top:calc(100% + 6px);z-index:3000;width:min(430px,88vw);max-height:62vh;overflow:auto;background:#fff;color:#1c2733;border:1px solid #c9d6e4;border-radius:12px;box-shadow:0 14px 34px rgba(0,0,0,.28);padding:6px}'
            . 'body.zenx-admin-skin.zenx-dark #zenx-admin-search-results{background:#1e242e;color:#e2e8f0;border-color:#39434f}'
            . '#zenx-admin-search-results a{display:block;padding:9px 11px;border-radius:8px;color:inherit;text-decoration:none}'
            . '#zenx-admin-search-results a .zsr-where{display:block;font-size:12px;opacity:.72}'
            . '#zenx-admin-search-results a.active,#zenx-admin-search-results a:hover{background:#e8f1fa}'
            . 'body.zenx-admin-skin.zenx-dark #zenx-admin-search-results a.active,body.zenx-admin-skin.zenx-dark #zenx-admin-search-results a:hover{background:#27313f}'
            . '#zenx-admin-search-results .zsr-none{padding:10px 11px;opacity:.75}'
            . '#zenx-help-bubble{position:fixed;z-index:2900;display:flex;align-items:center;gap:2px;background:#1b5fae;color:#fff;border:2px solid #8fc1f0;border-radius:999px;box-shadow:0 8px 22px rgba(0,0,0,.35);padding:4px 6px 4px 14px;touch-action:none;user-select:none}'
            . '#zenx-help-bubble.zenx-bubble-bottom-right{right:18px;bottom:calc(74px + env(safe-area-inset-bottom,0px))}'
            . '#zenx-help-bubble.zenx-bubble-bottom-left{left:18px;bottom:calc(18px + env(safe-area-inset-bottom,0px))}'
            . '#zenx-help-bubble a{color:#fff!important;font-weight:700;text-decoration:none;white-space:nowrap;padding:5px 2px;cursor:grab}'
            . '#zenx-help-bubble a .fa{margin-right:6px}'
            . '#zenx-help-bubble button{background:rgba(255,255,255,.18);color:#fff;border:0;border-radius:999px;width:26px;height:26px;line-height:1;font-size:15px;cursor:pointer;padding:0}'
            . '#zenx-help-bubble button:hover,#zenx-help-bubble button:focus{background:rgba(255,255,255,.35);outline:2px solid #fff}'
            . 'body.zenx-admin-skin.zenx-dark #zenx-help-bubble{background:#232b36;border-color:#8fc1f0}'
            . '@media(max-width:767px){#zenx-help-bubble{padding:3px 5px 3px 11px;font-size:13px}#zenx-help-bubble.zenx-bubble-bottom-right{right:10px;bottom:calc(68px + env(safe-area-inset-bottom,0px))}#zenx-help-bubble.zenx-bubble-bottom-left{left:10px;bottom:calc(10px + env(safe-area-inset-bottom,0px))}}'
            . '@media print{#zenx-help-bubble{display:none}}'
            . '@media(max-width:1600px){#zenx-admin-search{flex-basis:220px;min-width:200px;max-width:280px}}'
            . '@media(max-width:1320px){#zenx-admin-search{flex-basis:180px;min-width:165px;max-width:220px}}'
            . '@media(max-width:991px){.top-tier.zenx-has-admin-search .navbar-header{flex-wrap:wrap}#zenx-admin-search{flex:1 1 150px;max-width:none}}'
            . '</style>' . "\n";
        echo '<script>(function(){'
            . 'var INDEX=' . $json . ';var MAX=' . $max . ';var MAPLINK=' . ($mapOn ? 'true' : 'false') . ';var MAPON=' . ($bubbleOn ? 'true' : 'false') . ';var BUBBLEPOS=' . json_encode($bubblePos) . ';'
            . 'var PH=' . json_encode((string)$settings['placeholder']) . ';'
            . <<<'JS'
function ready(fn){if(document.readyState!=='loading')fn();else document.addEventListener('DOMContentLoaded',fn);}
ready(function(){
  if(document.getElementById('zenx-admin-search')&&document.getElementById('zenx-admin-help-link'))return;
  var host=document.querySelector('.top-tier .navbar-header')||document.querySelector('.top-tier')||document.body;
  var wrap=document.createElement('span');wrap.id='zenx-admin-search';
  if(INDEX.length){
    var input=document.createElement('input');
    input.type='search';input.placeholder=PH;input.setAttribute('aria-label','Search admin pages and settings');
    input.setAttribute('role','combobox');input.setAttribute('aria-expanded','false');
    input.setAttribute('aria-controls','zenx-admin-search-results');input.autocomplete='off';
    var box=document.createElement('div');box.id='zenx-admin-search-results';
    box.setAttribute('role','listbox');box.hidden=true;
    wrap.appendChild(input);wrap.appendChild(box);
    var active=-1,current=[];
    function score(e,q,words){
      var label=e.label.toLowerCase(),kw=e.keywords||'',s=0;
      if(label===q)s+=100;else if(label.indexOf(q)===0)s+=60;else if(label.indexOf(q)!==-1)s+=40;
      for(var i=0;i<words.length;i++){
        if(label.indexOf(words[i])!==-1)s+=15;
        else if(kw.indexOf(words[i])!==-1)s+=6;
        else return -1;
      }
      return s;
    }
    function render(){
      var q=input.value.trim().toLowerCase();
      box.innerHTML='';active=-1;current=[];
      if(q.length<2){box.hidden=true;input.setAttribute('aria-expanded','false');return;}
      var words=q.split(/\s+/);
      var hits=[];
      INDEX.forEach(function(e){var s=score(e,q,words);if(s>=0)hits.push({e:e,s:s});});
      hits.sort(function(a,b){return b.s-a.s||a.e.label.localeCompare(b.e.label);});
      current=hits.slice(0,MAX).map(function(h){return h.e;});
      if(!current.length){
        var none=document.createElement('div');none.className='zsr-none';
        none.textContent='No admin page matches. Try fewer words, or open Help / Map.';
        box.appendChild(none);
      }
      current.forEach(function(e,i){
        var a=document.createElement('a');a.href=e.url;a.setAttribute('role','option');a.id='zsr-'+i;
        var strong=document.createElement('strong');strong.textContent=e.label;
        var where=document.createElement('span');where.className='zsr-where';where.textContent=e.where;
        a.appendChild(strong);a.appendChild(where);box.appendChild(a);
      });
      box.hidden=false;input.setAttribute('aria-expanded','true');
    }
    function setActive(n){
      var links=box.querySelectorAll('a');
      if(!links.length)return;
      active=(n+links.length)%links.length;
      links.forEach(function(a,i){a.classList.toggle('active',i===active);});
      input.setAttribute('aria-activedescendant','zsr-'+active);
      links[active].scrollIntoView({block:'nearest'});
    }
    input.addEventListener('input',render);
    input.addEventListener('focus',render);
    input.addEventListener('keydown',function(ev){
      if(ev.key==='ArrowDown'){ev.preventDefault();setActive(active+1);}
      else if(ev.key==='ArrowUp'){ev.preventDefault();setActive(active-1);}
      else if(ev.key==='Enter'){
        var links=box.querySelectorAll('a');
        var target=links[active>=0?active:0];
        if(target){ev.preventDefault();window.location.href=target.href;}
      }
      else if(ev.key==='Escape'){box.hidden=true;input.blur();}
    });
    document.addEventListener('click',function(ev){
      if(!wrap.contains(ev.target))box.hidden=true;
    });
    document.addEventListener('keydown',function(ev){
      if((ev.ctrlKey||ev.metaKey)&&ev.key.toLowerCase()==='k'){
        ev.preventDefault();input.focus();input.select();
      }
    });
  }
  if(INDEX.length&&!document.getElementById('zenx-admin-search')){
    if(host===document.body){document.body.insertBefore(wrap,document.body.firstChild);}
    else{host.appendChild(wrap);}
  }
  // Help / Map in the header: the drop-down when the header has one,
  // otherwise a link beside Account / Logoff.
  if(MAPLINK&&!document.getElementById('zenx-help-menu-link')){
    var menus=[].filter.call(document.querySelectorAll('.headerBar .dropdown-menu,.upperMenu .dropdown-menu,.top-tier .dropdown-menu'),
      function(m){return !m.closest('#zenx-sidebar,nav.main-tier');});
    var list=menus.length?menus[menus.length-1]:document.querySelector('.upperMenu');
    if(list){
      var item=document.createElement('li'),link=document.createElement('a');
      link.id='zenx-help-menu-link';link.className='headerLink';
      link.href='index.php?cmd=zenx_admin_help';link.textContent='Help / Map';
      item.appendChild(link);
      var out=list.querySelector('a[href*="cmd=logoff"]');
      list.insertBefore(item,out&&out.parentNode.parentNode===list?out.parentNode:null);
    }
  }
  if(MAPON&&!document.getElementById('zenx-help-bubble')){
    var dismissed=false;
    try{dismissed=sessionStorage.getItem('zenx-help-bubble-dismissed')==='1';}catch(e){}
    if(!dismissed){
      var bubble=document.createElement('div');bubble.id='zenx-help-bubble';
      bubble.className='zenx-bubble-'+(BUBBLEPOS==='bottom-left'?'bottom-left':'bottom-right');
      var help=document.createElement('a');help.id='zenx-admin-help-link';
      help.href='index.php?cmd=zenx_admin_help';
      help.title='Where is everything in this admin? Drag to move.';
      help.innerHTML='<i class="fa fa-question-circle" aria-hidden="true"></i>Help / Map';
      var close=document.createElement('button');close.type='button';
      close.setAttribute('aria-label','Hide Help / Map bubble for this session');
      close.title='Hide for this session';close.innerHTML='&times;';
      close.addEventListener('click',function(ev){
        ev.preventDefault();ev.stopPropagation();
        try{sessionStorage.setItem('zenx-help-bubble-dismissed','1');}catch(e){}
        bubble.remove();
      });
      bubble.appendChild(help);bubble.appendChild(close);
      document.body.appendChild(bubble);
      // Restore a dragged position (this browser only).
      try{
        var saved=JSON.parse(localStorage.getItem('zenx-help-bubble-pos')||'null');
        if(saved&&typeof saved.left==='number'&&typeof saved.top==='number'){
          bubble.style.left=Math.max(0,Math.min(saved.left,window.innerWidth-60))+'px';
          bubble.style.top=Math.max(0,Math.min(saved.top,window.innerHeight-50))+'px';
          bubble.style.right='auto';bubble.style.bottom='auto';
        }
      }catch(e){}
      // Drag to move; a plain click still opens Help / Map.
      var drag=null,moved=false;
      help.addEventListener('pointerdown',function(ev){
        var r=bubble.getBoundingClientRect();
        drag={x:ev.clientX-r.left,y:ev.clientY-r.top};moved=false;
      });
      document.addEventListener('pointermove',function(ev){
        if(!drag)return;
        var left=ev.clientX-drag.x,top=ev.clientY-drag.y;
        if(Math.abs(left-bubble.getBoundingClientRect().left)>4||Math.abs(top-bubble.getBoundingClientRect().top)>4)moved=true;
        if(!moved)return;
        bubble.style.left=Math.max(0,Math.min(left,window.innerWidth-bubble.offsetWidth))+'px';
        bubble.style.top=Math.max(0,Math.min(top,window.innerHeight-bubble.offsetHeight))+'px';
        bubble.style.right='auto';bubble.style.bottom='auto';
      });
      document.addEventListener('pointerup',function(){
        if(drag&&moved){
          var r=bubble.getBoundingClientRect();
          try{localStorage.setItem('zenx-help-bubble-pos',JSON.stringify({left:r.left,top:r.top}));}catch(e){}
        }
        drag=null;
      });
      help.addEventListener('click',function(ev){
        if(moved){ev.preventDefault();moved=false;}
      });
    }
  }
  var nav=document.querySelector('.top-tier');
  if(nav){
    nav.classList.add('zenx-has-admin-search');
    var syncPad=function(){
      var h=nav.getBoundingClientRect().height;
      if(h>0){document.body.style.paddingTop=Math.ceil(h)+'px';}
    };
    syncPad();
    window.addEventListener('resize',syncPad);
    if(window.ResizeObserver){new ResizeObserver(syncPad).observe(nav);}
    setTimeout(syncPad,300);
  }
});
})();
JS
            . '</script>' . "\n";
    }

}

// Legacy class-name alias so companion plugins/templates that
// still reference the pre-rename name keep working.
if (!class_exists('zcObserverJnsAdminSkin', false)) {
    class_alias('zcObserverZenxAdminSkin', 'zcObserverJnsAdminSkin');
}
