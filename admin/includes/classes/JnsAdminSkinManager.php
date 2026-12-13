<?php
/**
 * zenX Admin - per-admin skin preferences.
 * @license GNU General Public License v2.0
 */
class JnsAdminSkinManager
{
    public static function presets(): array
    {
        return [
            'navy'     => ['label' => 'Navy',     'primary' => '#1b3a5c', 'accent' => '#2f80ed'],
            'teal'     => ['label' => 'Teal',     'primary' => '#0f4c4c', 'accent' => '#14b8a6'],
            'burgundy' => ['label' => 'Burgundy', 'primary' => '#5c1a2e', 'accent' => '#c0395e'],
            'forest'   => ['label' => 'Forest',   'primary' => '#1e4620', 'accent' => '#43a047'],
            'charcoal' => ['label' => 'Charcoal', 'primary' => '#2b2b2b', 'accent' => '#f39c12'],
            'purple'   => ['label' => 'Purple',   'primary' => '#3d2c6b', 'accent' => '#8e6fd8'],
            'slate'    => ['label' => 'Slate',    'primary' => '#37474f', 'accent' => '#29b6f6'],
            'custom'   => ['label' => 'Custom',   'primary' => '#1b3a5c', 'accent' => '#2f80ed'],
        ];
    }

    /** Choosable dashboard widgets (per-admin on/off). */
    public static function widgetDefaults(): array
    {
        return ['tax' => 1, 'house_credit' => 1, 'low_stock' => 1,
                'recent_customers' => 1, 'quick_links' => 1];
    }

    /** Header/topbar style choices (per-admin). */
    public static function topbarStyles(): array
    {
        return ['gradient' => 'Gradient', 'solid' => 'Solid', 'glass' => 'Glass',
                'minimal' => 'Minimal', 'dark' => 'Dark'];
    }

    /** Login-screen background choices (global: login is pre-auth). */
    public static function loginBackgrounds(): array
    {
        return ['splash' => 'zenX Splash', 'gradient' => 'Gradient',
                'plain' => 'Plain light', 'dark' => 'Dark'];
    }

    public static function defaults(): array
    {
        return ['enabled' => 1, 'preset' => 'navy', 'primary' => '#1b3a5c',
                'accent' => '#2f80ed', 'mode' => 'light', 'cards' => 1, 'stock_widgets' => 1, 'panels' => 1, 'panel_style' => 'cards',
                'widgets' => self::widgetDefaults(), 'menu_position' => 'left',
                'login_background' => 'splash', 'topbar_style' => 'gradient'];
    }

    public static function ensureSchema(): void
    {
        global $db;
        $db->Execute("CREATE TABLE IF NOT EXISTS " . TABLE_JNS_ADMIN_SKIN_PREFS . " (
            admin_id int NOT NULL DEFAULT 0,
            enabled tinyint NOT NULL DEFAULT 1,
            preset varchar(32) NOT NULL DEFAULT 'navy',
            primary_color varchar(7) NOT NULL DEFAULT '#1b3a5c',
            accent_color varchar(7) NOT NULL DEFAULT '#2f80ed',
            mode varchar(8) NOT NULL DEFAULT 'light',
            cards tinyint NOT NULL DEFAULT 1,
            stock_widgets tinyint NOT NULL DEFAULT 1,
            panels tinyint NOT NULL DEFAULT 1,
            panel_style varchar(16) NOT NULL DEFAULT 'cards',
            widgets text,
            menu_position varchar(8) NOT NULL DEFAULT 'left',
            login_background varchar(16) NOT NULL DEFAULT 'splash',
            topbar_style varchar(16) NOT NULL DEFAULT 'gradient',
            date_modified datetime DEFAULT NULL,
            PRIMARY KEY (admin_id)
        ) ENGINE=MyISAM");
        // Migrations for installs created before these columns existed.
        foreach (['stock_widgets' => 'cards', 'panels' => 'stock_widgets'] as $col => $after) {
            $cols = $db->Execute("SHOW COLUMNS FROM " . TABLE_JNS_ADMIN_SKIN_PREFS . " LIKE '" . $col . "'");
            if ($cols->EOF) {
                $db->Execute("ALTER TABLE " . TABLE_JNS_ADMIN_SKIN_PREFS .
                    " ADD " . $col . " tinyint NOT NULL DEFAULT 1 AFTER " . $after);
            }
        }
        $extra = ['panel_style' => "varchar(16) NOT NULL DEFAULT 'cards' AFTER panels",
                  'widgets' => "text AFTER panel_style",
                  'menu_position' => "varchar(8) NOT NULL DEFAULT 'left' AFTER widgets",
                  'login_background' => "varchar(16) NOT NULL DEFAULT 'splash' AFTER menu_position",
                  'topbar_style' => "varchar(16) NOT NULL DEFAULT 'gradient' AFTER login_background"];
        foreach ($extra as $col => $def) {
            $cols = $db->Execute("SHOW COLUMNS FROM " . TABLE_JNS_ADMIN_SKIN_PREFS . " LIKE '" . $col . "'");
            if ($cols->EOF) {
                $db->Execute("ALTER TABLE " . TABLE_JNS_ADMIN_SKIN_PREFS . " ADD " . $col . " " . $def);
            }
        }
    }

    public static function cleanWidgets($w): array
    {
        $out = self::widgetDefaults();
        if (is_array($w)) {
            foreach ($out as $k => $v) {
                if (array_key_exists($k, $w)) $out[$k] = !empty($w[$k]) ? 1 : 0;
            }
        }
        return $out;
    }

    private static function rowToPrefs(array $r): array
    {
        return ['enabled' => (int)$r['enabled'], 'preset' => $r['preset'],
                'primary' => $r['primary_color'], 'accent' => $r['accent_color'],
                'mode' => $r['mode'] === 'dark' ? 'dark' : 'light', 'cards' => (int)$r['cards'],
                'stock_widgets' => isset($r['stock_widgets']) ? (int)$r['stock_widgets'] : 1,
                'panels' => isset($r['panels']) ? (int)$r['panels'] : 1,
                'panel_style' => in_array($r['panel_style'] ?? '', ['cards','list','compact'], true) ? $r['panel_style'] : 'cards',
                'widgets' => self::cleanWidgets(isset($r['widgets']) ? json_decode((string)$r['widgets'], true) : null),
                'menu_position' => in_array($r['menu_position'] ?? '', ['left','right','top','bottom'], true) ? $r['menu_position'] : 'left',
                'login_background' => isset(self::loginBackgrounds()[$r['login_background'] ?? '']) ? $r['login_background'] : 'splash',
                'topbar_style' => isset(self::topbarStyles()[$r['topbar_style'] ?? '']) ? $r['topbar_style'] : 'gradient'];
    }

    /** Per-admin prefs, falling back to the global row (admin_id 0), then defaults. */
    public static function getPrefs(int $adminId): array
    {
        global $db;
        try {
            self::ensureSchema();
            foreach ([$adminId, 0] as $id) {
                if ($id < 0) continue;
                $q = $db->Execute("SELECT * FROM " . TABLE_JNS_ADMIN_SKIN_PREFS . " WHERE admin_id = " . (int)$id);
                if (!$q->EOF) return self::rowToPrefs($q->fields);
            }
        } catch (Throwable $e) {
        }
        return self::defaults();
    }

    public static function savePrefs(int $adminId, array $p): void
    {
        global $db;
        self::ensureSchema();
        $presets = self::presets();
        $preset = isset($presets[$p['preset'] ?? '']) ? $p['preset'] : 'navy';
        if ($preset !== 'custom') {
            $primary = $presets[$preset]['primary'];
            $accent = $presets[$preset]['accent'];
        } else {
            $primary = self::cleanColor($p['primary'] ?? '', '#1b3a5c');
            $accent = self::cleanColor($p['accent'] ?? '', '#2f80ed');
        }
        $db->Execute("REPLACE INTO " . TABLE_JNS_ADMIN_SKIN_PREFS .
            " (admin_id, enabled, preset, primary_color, accent_color, mode, cards, stock_widgets, panels, panel_style, widgets, menu_position, login_background, topbar_style, date_modified) VALUES (" .
            (int)$adminId . ", " . (!empty($p['enabled']) ? 1 : 0) . ", '" . zen_db_input($preset) . "', '" .
            $primary . "', '" . $accent . "', '" . (($p['mode'] ?? '') === 'dark' ? 'dark' : 'light') . "', " .
            (!empty($p['cards']) ? 1 : 0) . ", " . (!isset($p['stock_widgets']) || !empty($p['stock_widgets']) ? 1 : 0) . ", " .
            (!isset($p['panels']) || !empty($p['panels']) ? 1 : 0) . ", '" .
            (in_array($p['panel_style'] ?? '', ['cards','list','compact'], true) ? $p['panel_style'] : 'cards') . "', '" .
            zen_db_input(json_encode(self::cleanWidgets($p['widgets'] ?? null))) . "', '" .
            (in_array($p['menu_position'] ?? '', ['left','right','top','bottom'], true) ? $p['menu_position'] : 'left') . "', '" .
            (isset(self::loginBackgrounds()[$p['login_background'] ?? '']) ? $p['login_background'] : 'splash') . "', '" .
            (isset(self::topbarStyles()[$p['topbar_style'] ?? '']) ? $p['topbar_style'] : 'gradient') . "', NOW())");
        self::saveLoginBackground($p['login_background'] ?? 'splash');
    }

    /** Current global login background (admin_id 0 row, default splash). */
    public static function getLoginBackground(): string
    {
        global $db;
        try {
            self::ensureSchema();
            $q = $db->Execute("SELECT login_background FROM " . TABLE_JNS_ADMIN_SKIN_PREFS . " WHERE admin_id = 0");
            if (!$q->EOF && isset(self::loginBackgrounds()[$q->fields['login_background'] ?? ''])) {
                return $q->fields['login_background'];
            }
        } catch (Throwable $e) {
        }
        return 'splash';
    }

    /**
     * Store the login background globally and write the generated
     * stylesheet the (pre-auth) login page auto-loads. The choice is
     * in the filename, so switching is never stuck behind CSS cache.
     */
    public static function saveLoginBackground(string $choice): void
    {
        global $db;
        if (!isset(self::loginBackgrounds()[$choice])) $choice = 'splash';
        try {
            self::ensureSchema();
            $q = $db->Execute("SELECT admin_id FROM " . TABLE_JNS_ADMIN_SKIN_PREFS . " WHERE admin_id = 0");
            if ($q->EOF) {
                $db->Execute("INSERT INTO " . TABLE_JNS_ADMIN_SKIN_PREFS .
                    " (admin_id, login_background, date_modified) VALUES (0, '" . $choice . "', NOW())");
            } else {
                $db->Execute("UPDATE " . TABLE_JNS_ADMIN_SKIN_PREFS .
                    " SET login_background = '" . $choice . "', date_modified = NOW() WHERE admin_id = 0");
            }
        } catch (Throwable $e) {
        }
        self::writeLoginBackgroundCss($choice);
    }

    public static function writeLoginBackgroundCss(string $choice): void
    {
        if (!isset(self::loginBackgrounds()[$choice])) $choice = 'splash';
        $dir = dirname(__DIR__) . '/css';
        $rules = [
            'splash' => "/* zenX Admin login background: splash (default rules live in the main stylesheet) */\n",
            'gradient' => "html body#login::before, html body#login::after { content:none !important; }\n",
            'plain' => "html body#login { background:#eef2f7 !important; }\n" .
                "html body#login::before, html body#login::after { content:none !important; }\n" .
                "html body#login .login-card { box-shadow:0 18px 44px rgba(27,58,92,.18) !important; }\n",
            'dark' => "html body#login { background:radial-gradient(720px 460px at 12% -8%, rgba(47,128,237,.28), rgba(47,128,237,0) 62%), linear-gradient(145deg,#05080d 0%,#0b1119 55%,#101a26 100%) !important; }\n" .
                "html body#login::before, html body#login::after { content:none !important; }\n",
        ];
        foreach (array_keys(self::loginBackgrounds()) as $key) {
            $file = $dir . '/global_stylesheet_zenx_login_' . $key . '.css';
            if ($key === $choice) {
                @file_put_contents($file, $rules[$key]);
            } elseif (file_exists($file)) {
                @unlink($file);
            }
        }
    }

    public static function cleanColor(string $c, string $fallback): string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', trim($c)) ? strtolower(trim($c)) : $fallback;
    }

    /**
     * Body classes for the current admin page. Shared by the head
     * injection (global_jscript_zenx_admin_head.php, applies the skin
     * before first paint) and the footer observer (fallback + layout),
     * so the two can never drift apart.
     */
    public static function bodyClasses(array $prefs, string $cmd): array
    {
        $menuPos = in_array($prefs['menu_position'] ?? '', ['left','right','top','bottom'], true)
            ? $prefs['menu_position'] : 'left';
        $topbar = isset(self::topbarStyles()[$prefs['topbar_style'] ?? ''])
            ? $prefs['topbar_style'] : 'gradient';
        $classes = ['zenx-admin-skin', 'zenx-menu-' . $menuPos, 'zenx-topbar-' . $topbar];
        if (($prefs['mode'] ?? '') === 'dark') {
            $classes[] = 'zenx-dark';
        }
        // KPI bars duplicate the zenX cards; widgets are kept (restyled)
        // unless the admin turned them off for a clean dashboard.
        if (!empty($prefs['cards'])) {
            $classes[] = 'zenx-hide-kpi';
        }
        if (empty($prefs['stock_widgets'])) {
            $classes[] = 'zenx-hide-stock-widgets';
        }
        if (in_array($cmd, ['category_product_listing','categories','product','products_price_manager'], true)) {
            $classes[] = 'zenx-catprod';
        }
        if ($cmd === 'product') {
            $classes[] = 'zenx-prodedit';
        }
        // Page family classes for the all-pages redesign.
        $pageMap = [
            'orders' => 'orders', 'invoice' => 'orders', 'packingslip' => 'orders',
            'customers' => 'customers', 'customer_groups' => 'customers',
            'configuration' => 'configuration',
            'modules' => 'modules', 'plugin_manager' => 'modules',
            'jns_checks' => 'zenbooks', 'jns_house_credit' => 'housecredit',
            'jns_time_clock' => 'timeclock',
            'jns_template_settings' => 'templatesettings',
            'jns_additional_images' => 'additionalimages',
        ];
        if (isset($pageMap[$cmd])) {
            $classes[] = 'zenx-page-' . $pageMap[$cmd];
        } elseif (strpos($cmd, 'stats_') === 0 || strpos($cmd, 'report') !== false) {
            $classes[] = 'zenx-page-reports';
        } elseif ($cmd !== '') {
            $classes[] = 'zenx-page-generic';
        }
        return $classes;
    }

    /** Dashboard card data from existing store tables only. */
    public static function dashboardData(): array
    {
        global $db;
        // zenX dashboard replaces the stock KPI bars (hidden by CSS).
        $d = ['orders_today' => 0, 'sales_today' => 0.0, 'customers_today' => 0,
              'orders_week' => 0, 'sales_week' => 0.0, 'low_stock' => 0, 'recent' => []];
        try {
            $q = $db->Execute("SELECT COUNT(*) c, COALESCE(SUM(order_total),0) s FROM " . TABLE_ORDERS .
                " WHERE date_purchased >= CURDATE()");
            $d['orders_today'] = (int)$q->fields['c']; $d['sales_today'] = (float)$q->fields['s'];
            $q = $db->Execute("SELECT COUNT(*) c FROM " . TABLE_CUSTOMERS_INFO .
                " WHERE customers_info_date_account_created >= CURDATE()");
            $d['customers_today'] = (int)$q->fields['c'];
            $q = $db->Execute("SELECT COUNT(*) c, COALESCE(SUM(order_total),0) s FROM " . TABLE_ORDERS .
                " WHERE date_purchased >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
            $d['orders_week'] = (int)$q->fields['c']; $d['sales_week'] = (float)$q->fields['s'];
            $q = $db->Execute("SELECT COUNT(*) c FROM " . TABLE_PRODUCTS .
                " WHERE products_status = 1 AND products_quantity BETWEEN 1 AND 5");
            $d['low_stock'] = (int)$q->fields['c'];
            $q = $db->Execute("SELECT orders_id, customers_name, order_total, date_purchased FROM " . TABLE_ORDERS .
                " ORDER BY orders_id DESC LIMIT 5");
            while (!$q->EOF) { $d['recent'][] = $q->fields; $q->MoveNext(); }
        } catch (Throwable $e) {
        }
        return $d;
    }

    private static function tableExists(string $table): bool
    {
        global $db;
        try {
            $q = $db->Execute("SHOW TABLES LIKE '" . zen_db_input($table) . "'");
            return !$q->EOF;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Optional dashboard panels filling the blank middle of admin home.
     * Generic store data always; Zen Books tax transfers and House
     * Credit balances only when those plugins' tables exist.
     */
    public static function dashboardPanels(): array
    {
        global $db;
        $p = ['tax' => null, 'house_credit' => null, 'low_stock' => [], 'recent_customers' => []];
        try {
            // Sales tax collected (orders.order_tax), Mon-Sun week + month.
            $today = new DateTime('today');
            $weekStart = (clone $today)->modify('monday this week')->format('Y-m-d');
            $weekEnd = (clone $today)->modify('monday next week')->format('Y-m-d');
            $monthStart = (clone $today)->modify('first day of this month')->format('Y-m-d');
            $monthEnd = (clone $today)->modify('first day of next month')->format('Y-m-d');
            $collected = function ($start, $end) use ($db) {
                $q = $db->Execute("SELECT COUNT(*) n, COALESCE(SUM(order_tax),0) tax FROM " . TABLE_ORDERS .
                    " WHERE orders_status NOT IN (8,9,12) AND date_purchased >= '" . $start .
                    " 00:00:00' AND date_purchased < '" . $end . " 00:00:00'");
                return ['cents' => (int)round(((float)$q->fields['tax']) * 100), 'n' => (int)$q->fields['n']];
            };
            $week = $collected($weekStart, $weekEnd);
            $month = $collected($monthStart, $monthEnd);
            $recorded = null;
            if (self::tableExists('jns_checks_register_entries')) {
                $q = $db->Execute("SELECT COALESCE(SUM(-amount_cents),0) s FROM jns_checks_register_entries" .
                    " WHERE type IN ('tax_transfer','tax_payment') AND status <> 'void'" .
                    " AND entry_date >= '" . $monthStart . "' AND entry_date < '" . $monthEnd . "'");
                $recorded = (int)$q->fields['s'];
            }
            $p['tax'] = ['week_cents' => $week['cents'], 'week_n' => $week['n'],
                         'month_cents' => $month['cents'], 'month_n' => $month['n'],
                         'recorded_cents' => $recorded,
                         'to_set_aside_cents' => $recorded === null ? $month['cents']
                             : max(0, $month['cents'] - $recorded),
                         'has_books' => $recorded !== null];
        } catch (Throwable $e) {
        }
        try {
            if (self::tableExists('jns_house_credit_accounts')) {
                $rows = [];
                $total = 0;
                $q = $db->Execute("SELECT a.customers_id, a.credit_limit_cents, a.status," .
                    " c.customers_firstname, c.customers_lastname," .
                    " COALESCE((SELECT SUM(l.amount_cents) FROM jns_house_credit_ledger l" .
                    " WHERE l.account_id = a.account_id),0) AS balance_cents" .
                    " FROM jns_house_credit_accounts a" .
                    " LEFT JOIN " . TABLE_CUSTOMERS . " c ON c.customers_id = a.customers_id" .
                    " ORDER BY balance_cents DESC LIMIT 6");
                while (!$q->EOF) {
                    $bal = (int)$q->fields['balance_cents'];
                    if ($bal > 0) {
                        $rows[] = ['customers_id' => (int)$q->fields['customers_id'],
                            'name' => trim(($q->fields['customers_firstname'] ?? '') . ' ' . ($q->fields['customers_lastname'] ?? '')),
                            'balance_cents' => $bal,
                            'limit_cents' => (int)$q->fields['credit_limit_cents'],
                            'status' => (string)$q->fields['status']];
                    }
                    $q->MoveNext();
                }
                $q = $db->Execute("SELECT COALESCE(SUM(amount_cents),0) s FROM jns_house_credit_ledger");
                $total = max(0, (int)$q->fields['s']);
                $q = $db->Execute("SELECT COUNT(*) n FROM jns_house_credit_accounts WHERE status = 'active'");
                $p['house_credit'] = ['rows' => $rows, 'total_cents' => $total,
                                      'active_n' => (int)$q->fields['n']];
            }
        } catch (Throwable $e) {
        }
        try {
            $q = $db->Execute("SELECT p.products_id, p.products_model, p.products_quantity, pd.products_name" .
                " FROM " . TABLE_PRODUCTS . " p" .
                " LEFT JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd ON pd.products_id = p.products_id AND pd.language_id = 1" .
                " WHERE p.products_status = 1 AND p.products_quantity BETWEEN 1 AND 5" .
                " ORDER BY p.products_quantity ASC, p.products_id ASC LIMIT 8");
            while (!$q->EOF) { $p['low_stock'][] = $q->fields; $q->MoveNext(); }
            $q = $db->Execute("SELECT c.customers_id, c.customers_firstname, c.customers_lastname," .
                " c.customers_email_address, ci.customers_info_date_account_created AS created" .
                " FROM " . TABLE_CUSTOMERS . " c" .
                " LEFT JOIN " . TABLE_CUSTOMERS_INFO . " ci ON ci.customers_info_id = c.customers_id" .
                " ORDER BY c.customers_id DESC LIMIT 5");
            while (!$q->EOF) { $p['recent_customers'][] = $q->fields; $q->MoveNext(); }
        } catch (Throwable $e) {
        }
        return $p;
    }
}
