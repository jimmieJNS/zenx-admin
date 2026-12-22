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
class zcObserverZenxAdminSkin extends base
{
    public function __construct()
    {
        $this->attach($this, ['NOTIFY_ADMIN_FOOTER_END']);
    }

    public function updateNotifyAdminFooterEnd(&$callingClass, $notifier)
    {
        if (empty($_SESSION['admin_id'])) {
            return;
        }
        $this->zenBooksHeaderButton();
        $manager = dirname(__DIR__) . '/ZenxAdminSkinManager.php';
        if (!file_exists($manager)) {
            return;
        }
        require_once $manager;
        $prefs = ZenxAdminSkinManager::getPrefs((int)$_SESSION['admin_id']);
        if (empty($prefs['enabled'])) {
            return;
        }
        $primary = ZenxAdminSkinManager::cleanColor($prefs['primary'], '#1b3a5c');
        $accent = ZenxAdminSkinManager::cleanColor($prefs['accent'], '#2f80ed');
        // Normally already set in the head (no flash); repeated here as
        // the fallback for pages that never load the head injection.
        echo '<style>:root{--zenx-primary:' . $primary . ';--zenx-accent:' . $accent . ';}</style>' . "\n";
        $cmdEarly = is_string($_GET['cmd'] ?? null) ? $_GET['cmd'] : '';
        $bodyClasses = '"' . implode('","', ZenxAdminSkinManager::bodyClasses($prefs, $cmdEarly)) . '"';
        echo '<script>document.body.classList.add(' . $bodyClasses . ');</script>' . "\n";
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
  var basePadTop=parseFloat(getComputedStyle(document.body).paddingTop)||50;
  function layoutOffsets(){
    var pos=document.body.classList.contains('zenx-menu-top')?'top':
      document.body.classList.contains('zenx-menu-bottom')?'bottom':'';
    document.body.style.paddingTop='';document.body.style.paddingBottom='';
    side.style.top='';
    if(!pos||window.innerWidth<=991)return;
    if(pos==='top'){
      var tt=document.querySelector('.top-tier');
      var h=tt?tt.getBoundingClientRect().height:50;
      side.style.top=h+'px';
      document.body.style.paddingTop=(basePadTop+54)+'px';
    }else{
      document.body.style.paddingBottom='54px';
    }
  }
  layoutOffsets();
  window.addEventListener('resize',layoutOffsets);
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
    li.addEventListener('mouseenter',function(){
      if(!hoverOK||window.innerWidth<=991)return;
      if(closeTimer){clearTimeout(closeTimer);closeTimer=null;}
      if(suppress||li.classList.contains('open'))return;
      // Small intent delay so sweeping down the sidebar does not
      // flash every section open.
      openTimer=setTimeout(function(){
        openTimer=null;closeOthers(li);setOpen(li,true);
      },120);
    });
    li.addEventListener('mouseleave',function(){
      suppress=false;
      if(openTimer){clearTimeout(openTimer);openTimer=null;}
      if(!hoverOK||window.innerWidth<=991)return;
      // Grace period so moving into the submenu (or briefly off
      // the edge) does not slam it shut.
      closeTimer=setTimeout(function(){
        closeTimer=null;setOpen(li,false);
      },250);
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

        // Product edit page redesign: regroup the stock form's fields
        // into section cards with a section nav + sticky save bar.
        // Pure DOM move of the existing fields - names/values/submit
        // are untouched, so saving works the same as stock.
        if ($cmdEarly === 'product') {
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
  // Active nav pill while scrolling.
  var btns=nav.querySelectorAll('button');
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
            $cards = [
                ['Orders today', (string)$d['orders_today']],
                ['Sales today', $cur . number_format($d['sales_today'], 2)],
                ['New customers today', (string)$d['customers_today']],
                ['Orders (7 days)', (string)$d['orders_week']],
                ['Sales (7 days)', $cur . number_format($d['sales_week'], 2)],
                ['Low stock (1-5)', (string)$d['low_stock']],
            ];
            $html = '<div class="zenx-cards">';
            foreach ($cards as $c) {
                $html .= '<div class="zenx-card"><div class="zenx-card-value">' .
                    htmlspecialchars($c[1], ENT_QUOTES) . '</div><div class="zenx-card-label">' .
                    htmlspecialchars($c[0], ENT_QUOTES) . '</div></div>';
            }
            $html .= '</div>';
            if (empty($prefs['stock_widgets']) && !empty($d['recent'])) {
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
                . 'd.className="zenx-dashboard";d.innerHTML=' . json_encode($html) . ';'
                . 'var t=document.querySelector(".dashboard-wrapper");'
                . 'if(t){t.insertBefore(d,t.firstChild);return;}'
                . 'var nav=document.querySelector("nav.main-tier")'
                . '||document.querySelector(".navbar-fixed-top");'
                . 'if(nav&&nav.parentNode){d.classList.add("container-fluid");'
                . 'nav.parentNode.insertBefore(d,nav.nextSibling);}'
                . '})();</script>' . "\n";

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
                $link = function ($const, $params = '') {
                    return defined($const) && function_exists('zen_href_link')
                        ? zen_href_link(constant($const), $params) : '';
                };
                $html = '';
                if (!empty($w['tax']) && !empty($panels['tax'])) {
                    $t = $panels['tax'];
                    $href = !empty($t['has_books']) ? $link('FILENAME_ZENX_CHECKS') : '';
                    $html .= '<section class="zenx-panel"><h3>Sales tax to set aside</h3>'
                        . '<div class="zenx-panel-big">' . $money($t['to_set_aside_cents']) . '</div>'
                        . '<ul class="zenx-panel-rows">'
                        . '<li><span>This week</span><strong>' . $money($t['week_cents']) . '</strong></li>'
                        . '<li><span>This month (' . (int)$t['month_n'] . ' orders)</span><strong>' . $money($t['month_cents']) . '</strong></li>';
                    if ($t['recorded_cents'] !== null) {
                        $html .= '<li><span>Transferred / paid</span><strong>' . $money($t['recorded_cents']) . '</strong></li>';
                    }
                    $html .= '</ul>'
                        . ($href !== '' ? '<a class="zenx-panel-link" href="' . $esc($href) . '">Open zenX Zen Books</a>' : '')
                        . '</section>';
                }
                if (!empty($w['house_credit']) && !empty($panels['house_credit'])) {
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
                if (!empty($w['low_stock'])) {
                    $href = $link('FILENAME_STATS_LOW_STOCK');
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
                    $html .= ($href !== '' ? '<a class="zenx-panel-link" href="' . $esc($href) . '">Low stock report</a>' : '')
                        . '</section>';
                }
                if (!empty($w['recent_customers']) && !empty($panels['recent_customers'])) {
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
                        ['Categories / Products', 'FILENAME_CATEGORIES'],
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
                        . 'd.className="zenx-dashboard";d.innerHTML=' . json_encode($wrap) . ';'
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
        // Layout finished: reveal the page (the head injection hid the
        // stock-layout body behind html.zenx-pending to kill the flash).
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
            . 'a.href=' . json_encode($href) . ';'
            . 'a.title="Open zenX Zen Books";a.setAttribute("aria-label","Open zenX Zen Books");'
            . ($active ? 'a.className="zenx-zen-books-active";a.setAttribute("aria-current","page");' : '')
            . 'a.innerHTML=\'<i class="fa fa-book" aria-hidden="true"></i><span>zenX Zen Books</span>\';'
            . 'head.appendChild(a);nav.classList.add("zenx-has-zen-books-btn");'
            . '})();</script>' . "\n";
    }
}

// Legacy class-name alias so companion plugins/templates that
// still reference the pre-rename name keep working.
if (!class_exists('zcObserverJnsAdminSkin', false)) {
    class_alias('zcObserverZenxAdminSkin', 'zcObserverJnsAdminSkin');
}
