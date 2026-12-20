<?php
/**
 * zenX Admin - per-admin skin preferences.
 * @license GNU General Public License v2.0
 */
class ZenxAdminSkinManager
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

    /**
     * Create / migrate the preferences table. Idempotent and
     * non-destructive: CREATE TABLE IF NOT EXISTS, then add only the
     * columns that are missing (existing rows keep their saved
     * preferences; new columns take their defaults).
     *
     * Called ONLY from the installer's executeInstall() and
     * executeUpgrade() - never at runtime. Ordinary admin page loads
     * must not run DDL; the read paths below fail soft to defaults if
     * the table is missing or not yet upgraded.
     */
    public static function ensureSchema(): void
    {
        global $db;
        if (!defined('TABLE_ZENX_ADMIN_SKIN_PREFS')) {
            if (!defined('DB_PREFIX')) {
                return;
            }
            define('TABLE_ZENX_ADMIN_SKIN_PREFS', DB_PREFIX . 'zenx_admin_skin_prefs');
        }
        $columns = [
            'admin_id' => 'int NOT NULL DEFAULT 0',
            'enabled' => 'tinyint NOT NULL DEFAULT 1',
            'preset' => "varchar(32) NOT NULL DEFAULT 'navy'",
            'primary_color' => "varchar(7) NOT NULL DEFAULT '#1b3a5c'",
            'accent_color' => "varchar(7) NOT NULL DEFAULT '#2f80ed'",
            'mode' => "varchar(8) NOT NULL DEFAULT 'light'",
            'cards' => 'tinyint NOT NULL DEFAULT 1',
            'stock_widgets' => 'tinyint NOT NULL DEFAULT 1',
            'panels' => 'tinyint NOT NULL DEFAULT 1',
            'panel_style' => "varchar(16) NOT NULL DEFAULT 'cards'",
            'widgets' => 'text',
            'menu_position' => "varchar(8) NOT NULL DEFAULT 'left'",
            'login_background' => "varchar(16) NOT NULL DEFAULT 'splash'",
            'topbar_style' => "varchar(16) NOT NULL DEFAULT 'gradient'",
            'date_modified' => 'datetime DEFAULT NULL',
        ];
        $defs = [];
        foreach ($columns as $col => $def) {
            $defs[] = $col . ' ' . $def;
        }
        // No ENGINE clause: fresh tables use the server default
        // engine. Existing tables keep whatever engine they have.
        $db->Execute("CREATE TABLE IF NOT EXISTS " . TABLE_ZENX_ADMIN_SKIN_PREFS . " (" .
            implode(', ', $defs) . ", PRIMARY KEY (admin_id))");
        // Migration for tables created by older versions: add any
        // missing columns (appended; column order does not matter,
        // every query names its columns). Existing rows are untouched
        // apart from the new columns' defaults.
        $existing = [];
        $cols = $db->Execute("SHOW COLUMNS FROM " . TABLE_ZENX_ADMIN_SKIN_PREFS);
        while (!$cols->EOF) {
            $existing[strtolower((string)$cols->fields['Field'])] = true;
            $cols->MoveNext();
        }
        foreach ($columns as $col => $def) {
            if (!isset($existing[$col])) {
                $db->Execute("ALTER TABLE " . TABLE_ZENX_ADMIN_SKIN_PREFS .
                    " ADD " . $col . " " . $def);
            }
        }
    }

    /**
     * Normalize widget on/off values. With $submitted = false (reading
     * stored prefs) missing keys take the all-on defaults. With
     * $submitted = true the array is a submitted form state and is
     * authoritative: a widget missing from it was unchecked, so it is
     * OFF - browsers send nothing for unchecked boxes.
     */
    public static function cleanWidgets($w, bool $submitted = false): array
    {
        $out = $submitted
            ? array_map(static function () { return 0; }, self::widgetDefaults())
            : self::widgetDefaults();
        if (is_array($w)) {
            foreach ($out as $k => $v) {
                if (array_key_exists($k, $w)) {
                    $out[$k] = (is_scalar($w[$k]) && !empty($w[$k])) ? 1 : 0;
                }
            }
        }
        return $out;
    }

    /** Scalar string from untrusted input; arrays/objects become ''. */
    private static function str($v): string
    {
        return is_string($v) ? $v : (is_int($v) || is_float($v) ? (string)$v : '');
    }

    private static function rowToPrefs(array $r): array
    {
        // Every field is optional here: a table that predates a column
        // (upgrade not run yet) must still read as sane defaults
        // instead of raising undefined-key warnings.
        $d = self::defaults();
        return ['enabled' => isset($r['enabled']) ? (int)$r['enabled'] : $d['enabled'],
                'preset' => isset(self::presets()[self::str($r['preset'] ?? '')]) ? self::str($r['preset']) : $d['preset'],
                'primary' => self::cleanColor($r['primary_color'] ?? '', $d['primary']),
                'accent' => self::cleanColor($r['accent_color'] ?? '', $d['accent']),
                'mode' => self::str($r['mode'] ?? '') === 'dark' ? 'dark' : 'light',
                'cards' => isset($r['cards']) ? (int)$r['cards'] : $d['cards'],
                'stock_widgets' => isset($r['stock_widgets']) ? (int)$r['stock_widgets'] : 1,
                'panels' => isset($r['panels']) ? (int)$r['panels'] : 1,
                'panel_style' => in_array(self::str($r['panel_style'] ?? ''), ['cards','list','compact'], true) ? self::str($r['panel_style']) : 'cards',
                'widgets' => self::cleanWidgets(isset($r['widgets']) && is_string($r['widgets']) ? json_decode($r['widgets'], true) : null),
                'menu_position' => in_array(self::str($r['menu_position'] ?? ''), ['left','right','top','bottom'], true) ? self::str($r['menu_position']) : 'left',
                'login_background' => isset(self::loginBackgrounds()[self::str($r['login_background'] ?? '')]) ? self::str($r['login_background']) : 'splash',
                'topbar_style' => isset(self::topbarStyles()[self::str($r['topbar_style'] ?? '')]) ? self::str($r['topbar_style']) : 'gradient'];
    }

    /**
     * Per-admin prefs, falling back to the global row (admin_id 0),
     * then defaults. Read-only and fail-soft: if the table does not
     * exist yet (install/upgrade not run), defaults are returned -
     * schema is created by the installer only, never here.
     */
    public static function getPrefs(int $adminId): array
    {
        global $db;
        if (!self::prefsTableExists()) {
            return self::defaults();
        }
        try {
            foreach ([$adminId, 0] as $id) {
                if ($id < 0) continue;
                $q = $db->Execute("SELECT * FROM " . TABLE_ZENX_ADMIN_SKIN_PREFS . " WHERE admin_id = " . (int)$id);
                if (!$q->EOF) return self::rowToPrefs($q->fields);
            }
        } catch (Throwable $e) {
        }
        return self::defaults();
    }

    public static function savePrefs(int $adminId, array $p): void
    {
        global $db;
        // No schema work here: the table is created/migrated by the
        // installer (install + upgrade) only. If it is missing or
        // behind, the write below fails soft instead of fataling the
        // settings page; running Install/Upgrade in Plugin Manager
        // creates the table and saving then works.
        // Every field is validated as a scalar string first: a field
        // sent as an array (preset[], primary[], ...) must fall back
        // to its default, never fatal.
        $presets = self::presets();
        $preset = isset($presets[self::str($p['preset'] ?? '')]) ? self::str($p['preset']) : 'navy';
        if ($preset !== 'custom') {
            $primary = $presets[$preset]['primary'];
            $accent = $presets[$preset]['accent'];
        } else {
            $primary = self::cleanColor($p['primary'] ?? '', '#1b3a5c');
            $accent = self::cleanColor($p['accent'] ?? '', '#2f80ed');
        }
        try {
            if (!self::prefsColumnsExist(['admin_id', 'enabled', 'preset', 'primary_color',
                    'accent_color', 'mode', 'cards', 'stock_widgets', 'panels', 'panel_style',
                    'widgets', 'menu_position', 'login_background', 'topbar_style', 'date_modified'])) {
                throw new RuntimeException('zenX Admin prefs table missing or not upgraded');
            }
            $db->Execute("REPLACE INTO " . TABLE_ZENX_ADMIN_SKIN_PREFS .
                " (admin_id, enabled, preset, primary_color, accent_color, mode, cards, stock_widgets, panels, panel_style, widgets, menu_position, login_background, topbar_style, date_modified) VALUES (" .
                (int)$adminId . ", " . (!empty($p['enabled']) ? 1 : 0) . ", '" . zen_db_input($preset) . "', '" .
                $primary . "', '" . $accent . "', '" . (self::str($p['mode'] ?? '') === 'dark' ? 'dark' : 'light') . "', " .
                (!empty($p['cards']) ? 1 : 0) . ", " . (!isset($p['stock_widgets']) || !empty($p['stock_widgets']) ? 1 : 0) . ", " .
                (!isset($p['panels']) || !empty($p['panels']) ? 1 : 0) . ", '" .
                (in_array(self::str($p['panel_style'] ?? ''), ['cards','list','compact'], true) ? self::str($p['panel_style']) : 'cards') . "', '" .
                // A widgets array in $p is a submitted form state:
                // widgets missing from it were unchecked = off.
                zen_db_input(json_encode(array_key_exists('widgets', $p)
                    ? self::cleanWidgets($p['widgets'], true)
                    : self::widgetDefaults())) . "', '" .
                (in_array(self::str($p['menu_position'] ?? ''), ['left','right','top','bottom'], true) ? self::str($p['menu_position']) : 'left') . "', '" .
                (isset(self::loginBackgrounds()[self::str($p['login_background'] ?? '')]) ? self::str($p['login_background']) : 'splash') . "', '" .
                (isset(self::topbarStyles()[self::str($p['topbar_style'] ?? '')]) ? self::str($p['topbar_style']) : 'gradient') . "', NOW())");
        } catch (Throwable $e) {
        }
        self::saveLoginBackground($p['login_background'] ?? 'splash');
    }

    /**
     * Current global login background (admin_id 0 row, default
     * splash). Read-only and fail-soft to the default if the table
     * is missing - schema is the installer's job, never runtime.
     */
    public static function getLoginBackground(): string
    {
        global $db;
        if (!self::prefsTableExists()) {
            return 'splash';
        }
        try {
            // SELECT * (not the login_background column by name) so a
            // table that predates that column reads as the default
            // instead of erroring.
            $q = $db->Execute("SELECT * FROM " . TABLE_ZENX_ADMIN_SKIN_PREFS . " WHERE admin_id = 0");
            if (!$q->EOF && isset(self::loginBackgrounds()[self::str($q->fields['login_background'] ?? '')])) {
                return self::str($q->fields['login_background']);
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
    public static function saveLoginBackground($choice): void
    {
        global $db;
        $choice = self::str($choice);
        if (!isset(self::loginBackgrounds()[$choice])) $choice = 'splash';
        try {
            // No schema work at runtime (installer only); if the table
            // is missing or behind, the DB write is skipped and the
            // generated stylesheet below still carries the choice.
            if (!self::prefsColumnsExist(['admin_id', 'login_background', 'date_modified'])) {
                throw new RuntimeException('zenX Admin prefs table missing or not upgraded');
            }
            $q = $db->Execute("SELECT admin_id FROM " . TABLE_ZENX_ADMIN_SKIN_PREFS . " WHERE admin_id = 0");
            if ($q->EOF) {
                $db->Execute("INSERT INTO " . TABLE_ZENX_ADMIN_SKIN_PREFS .
                    " (admin_id, login_background, date_modified) VALUES (0, '" . $choice . "', NOW())");
            } else {
                $db->Execute("UPDATE " . TABLE_ZENX_ADMIN_SKIN_PREFS .
                    " SET login_background = '" . $choice . "', date_modified = NOW() WHERE admin_id = 0");
            }
        } catch (Throwable $e) {
        }
        self::writeLoginBackgroundCss($choice);
    }

    public static function writeLoginBackgroundCss($choice): void
    {
        $choice = self::str($choice);
        if (!isset(self::loginBackgrounds()[$choice])) $choice = 'splash';
        $dir = dirname(__DIR__) . '/css';
        $rules = [
            'splash' => "/* zenX Admin login background: splash (default rules live in the main stylesheet) */\n",
            'gradient' => "html body#login::before, html body#login::after { content:none !important; }\n",
            'plain' => "html body#login { background:#eef2f7 !important; }\n" .
                "html body#login::before, html body#login::after { content:none !important; }\n" .
                "html body#login .login-card, html body#login .login-main-div { box-shadow:0 18px 44px rgba(27,58,92,.18) !important; }\n",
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

    public static function cleanColor($c, string $fallback): string
    {
        $c = trim(self::str($c));
        return preg_match('/^#[0-9a-fA-F]{6}$/', $c) ? strtolower($c) : $fallback;
    }

    /**
     * Left symbol of the store's default currency, for dashboard
     * money figures. Falls back to '$' when the currency cannot be
     * resolved. Cached per request.
     */
    public static function currencySymbol(): string
    {
        static $symbol = null;
        if ($symbol !== null) {
            return $symbol;
        }
        $symbol = '$';
        global $db;
        if (!defined('TABLE_CURRENCIES') || !defined('DEFAULT_CURRENCY') || empty($db)) {
            return $symbol;
        }
        try {
            $code = preg_replace('/[^A-Za-z]/', '', (string)DEFAULT_CURRENCY);
            if ($code !== '') {
                $q = $db->Execute("SELECT symbol_left FROM " . TABLE_CURRENCIES .
                    " WHERE code = '" . $code . "' LIMIT 1");
                if (!$q->EOF && trim((string)$q->fields['symbol_left']) !== '') {
                    $symbol = trim((string)$q->fields['symbol_left']);
                }
            }
        } catch (Throwable $e) {
        }
        return $symbol;
    }

    /**
     * Body classes for the current admin page. Shared by the head
     * injection (global_jscript_zenx_admin_head.php, applies the skin
     * before first paint) and the footer observer (fallback + layout),
     * so the two can never drift apart.
     */
    public static function bodyClasses(array $prefs, string $cmd): array
    {
        $menuPos = in_array(self::str($prefs['menu_position'] ?? ''), ['left','right','top','bottom'], true)
            ? self::str($prefs['menu_position']) : 'left';
        $topbar = isset(self::topbarStyles()[self::str($prefs['topbar_style'] ?? '')])
            ? self::str($prefs['topbar_style']) : 'gradient';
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
            'zenx_checks' => 'zenbooks', 'zenx_house_credit' => 'housecredit',
            'zenx_time_clock' => 'timeclock',
            'zenx_template_settings' => 'templatesettings',
            'zenx_additional_images' => 'additionalimages',
        ];
        if (isset($pageMap[$cmd])) {
            $classes[] = 'zenx-page-' . $pageMap[$cmd];
        } elseif (strpos($cmd, 'stats_') === 0 || strpos($cmd, 'report') !== false) {
            $classes[] = 'zenx-page-reports';
        } elseif ($cmd !== '') {
            $classes[] = 'zenx-page-generic';
        }
        // Per-page hook for every admin page (plugin pages included),
        // e.g. zenx-cmd-sitemapxml, so the stylesheet can target one
        // legacy plugin page without touching its files.
        $cmdClass = preg_replace('/[^a-z0-9_-]+/', '-', strtolower($cmd));
        if ($cmdClass !== '' && $cmdClass !== '-') {
            $classes[] = 'zenx-cmd-' . trim($cmdClass, '-');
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
            // Escape LIKE wildcards so underscores in the table name
            // match literally.
            $like = str_replace(['\\', '_', '%'], ['\\\\', '\\_', '\\%'], $table);
            $q = $db->Execute("SHOW TABLES LIKE '" . zen_db_input($like) . "'");
            return !$q->EOF;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Does the preferences table exist? Checked once per request
     * (cached) so the read paths can fail soft to defaults when the
     * table is missing - install/upgrade not run, or purged while
     * the plugin is still installed - without running any schema
     * changes at runtime and without depending on the DB layer
     * throwing on a missing-table SELECT.
     */
    private static function prefsTableExists(): bool
    {
        static $exists = null;
        if ($exists === null) {
            $exists = defined('TABLE_ZENX_ADMIN_SKIN_PREFS')
                && self::tableExists(TABLE_ZENX_ADMIN_SKIN_PREFS);
        }
        return $exists;
    }

    /**
     * Are all of these prefs columns present? Used only on the
     * (infrequent) save paths, so a table that predates a column
     * fails soft instead of erroring on a write that names it.
     * Column list is read once per request.
     */
    private static function prefsColumnsExist(array $required): bool
    {
        if (!self::prefsTableExists()) {
            return false;
        }
        static $columns = null;
        if ($columns === null) {
            global $db;
            $columns = [];
            try {
                $q = $db->Execute("SHOW COLUMNS FROM " . TABLE_ZENX_ADMIN_SKIN_PREFS);
                while (!$q->EOF) {
                    $columns[strtolower((string)$q->fields['Field'])] = true;
                    $q->MoveNext();
                }
            } catch (Throwable $e) {
                $columns = [];
            }
        }
        foreach ($required as $col) {
            if (!isset($columns[$col])) {
                return false;
            }
        }
        return true;
    }

    /**
     * Language to read product / order-status names in, on any store:
     * the admin session's language first, then the store's
     * DEFAULT_LANGUAGE (matched against languages.code), then the
     * first language in the table. Null only if no language can be
     * resolved at all - callers then fall back to a name in any
     * language. Never assumes a specific language_id exists.
     */
    private static function resolveLanguageId(): ?int
    {
        static $resolved = false;
        static $languageId = null;
        if ($resolved) {
            return $languageId;
        }
        $resolved = true;
        if (!empty($_SESSION['languages_id']) && (int)$_SESSION['languages_id'] > 0) {
            $languageId = (int)$_SESSION['languages_id'];
            return $languageId;
        }
        global $db;
        if (!defined('TABLE_LANGUAGES') || empty($db)) {
            return null;
        }
        try {
            if (defined('DEFAULT_LANGUAGE') && trim((string)DEFAULT_LANGUAGE) !== '') {
                $code = preg_replace('/[^A-Za-z0-9_-]/', '', (string)DEFAULT_LANGUAGE);
                if ($code !== '') {
                    $q = $db->Execute("SELECT languages_id FROM " . TABLE_LANGUAGES .
                        " WHERE code = '" . $code . "' LIMIT 1");
                    if (!$q->EOF && (int)$q->fields['languages_id'] > 0) {
                        $languageId = (int)$q->fields['languages_id'];
                        return $languageId;
                    }
                }
            }
            $q = $db->Execute("SELECT languages_id FROM " . TABLE_LANGUAGES .
                " ORDER BY languages_id ASC LIMIT 1");
            if (!$q->EOF && (int)$q->fields['languages_id'] > 0) {
                $languageId = (int)$q->fields['languages_id'];
            }
        } catch (Throwable $e) {
            $languageId = null;
        }
        return $languageId;
    }

    /**
     * Order statuses that are not real sales for the tax panel -
     * cancelled / refunded / quote / void - detected by NAME on
     * whatever store this runs on, never by hardcoded status IDs
     * (IDs differ per store; a vanilla store's cancelled status is
     * not the same ID as a customized store's). Names are checked in
     * the resolved language first, then in any other language the
     * status has a name in. If nothing matches, or the lookup fails,
     * nothing is excluded.
     */
    private static function excludedOrderStatusIds(): array
    {
        global $db;
        if (!defined('TABLE_ORDERS_STATUS') || empty($db)) {
            return [];
        }
        try {
            $namesById = [];
            $q = $db->Execute("SELECT orders_status_id, language_id, orders_status_name FROM " .
                TABLE_ORDERS_STATUS);
            while (!$q->EOF) {
                $namesById[(int)$q->fields['orders_status_id']][(int)$q->fields['language_id']] =
                    (string)$q->fields['orders_status_name'];
                $q->MoveNext();
            }
            $languageId = self::resolveLanguageId();
            $excluded = [];
            foreach ($namesById as $statusId => $names) {
                // Resolved language first, then any other language.
                $ordered = [];
                if ($languageId !== null && isset($names[$languageId])) {
                    $ordered[] = $names[$languageId];
                    unset($names[$languageId]);
                }
                $ordered = array_merge($ordered, array_values($names));
                foreach ($ordered as $name) {
                    // Word-start match, case-insensitive: Cancel,
                    // Cancelled, Canceled, Refund(ed), Quote, Void(ed).
                    if (preg_match('/\b(?:cancel|cancelled|canceled|refund|quote|void)/i', $name)) {
                        $excluded[] = $statusId;
                        break;
                    }
                }
            }
            sort($excluded);
            return $excluded;
        } catch (Throwable $e) {
            return [];
        }
    }

    /** Actual name of a companion plugin table, honouring DB_PREFIX. */
    private static function resolvedTable(string $name): string
    {
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        if ($prefix !== '' && self::tableExists($prefix . $name)) {
            return $prefix . $name;
        }
        return self::tableExists($name) ? $name : '';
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
            // Exclude cancelled/refunded/quote/void orders from the tax
            // figures, detected by status name on this store (see
            // excludedOrderStatusIds). No match / lookup failure means
            // exclude nothing.
            $excludedStatusIds = self::excludedOrderStatusIds();
            $statusClause = $excludedStatusIds === [] ? ''
                : "orders_status NOT IN (" . implode(',', $excludedStatusIds) . ") AND ";
            $collected = function ($start, $end) use ($db, $statusClause) {
                $q = $db->Execute("SELECT COUNT(*) n, COALESCE(SUM(order_tax),0) tax FROM " . TABLE_ORDERS .
                    " WHERE " . $statusClause . "date_purchased >= '" . $start .
                    " 00:00:00' AND date_purchased < '" . $end . " 00:00:00'");
                return ['cents' => (int)round(((float)$q->fields['tax']) * 100), 'n' => (int)$q->fields['n']];
            };
            $week = $collected($weekStart, $weekEnd);
            $month = $collected($monthStart, $monthEnd);
            $recorded = null;
            $checksTable = self::resolvedTable('zenx_checks_register_entries');
            if ($checksTable !== '') {
                $q = $db->Execute("SELECT COALESCE(SUM(-amount_cents),0) s FROM " . $checksTable .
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
            $hcAccounts = self::resolvedTable('zenx_house_credit_accounts');
            $hcLedger = self::resolvedTable('zenx_house_credit_ledger');
            if ($hcAccounts !== '' && $hcLedger !== '') {
                $rows = [];
                $total = 0;
                $q = $db->Execute("SELECT a.customers_id, a.credit_limit_cents, a.status," .
                    " c.customers_firstname, c.customers_lastname," .
                    " COALESCE((SELECT SUM(l.amount_cents) FROM " . $hcLedger . " l" .
                    " WHERE l.account_id = a.account_id),0) AS balance_cents" .
                    " FROM " . $hcAccounts . " a" .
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
                $q = $db->Execute("SELECT COALESCE(SUM(amount_cents),0) s FROM " . $hcLedger);
                $total = max(0, (int)$q->fields['s']);
                $q = $db->Execute("SELECT COUNT(*) n FROM " . $hcAccounts . " WHERE status = 'active'");
                $p['house_credit'] = ['rows' => $rows, 'total_cents' => $total,
                                      'active_n' => (int)$q->fields['n']];
            }
        } catch (Throwable $e) {
        }
        try {
            // Product names in the resolved language (session, else
            // DEFAULT_LANGUAGE, else first language), falling back to
            // the name in any language when there is no description in
            // the resolved one. No assumed language_id.
            $languageId = self::resolveLanguageId();
            $q = $db->Execute("SELECT p.products_id, p.products_model, p.products_quantity," .
                " COALESCE(NULLIF(pd.products_name, ''), (SELECT pd2.products_name FROM " .
                TABLE_PRODUCTS_DESCRIPTION . " pd2 WHERE pd2.products_id = p.products_id" .
                " AND pd2.products_name <> '' ORDER BY pd2.language_id ASC LIMIT 1)) AS products_name" .
                " FROM " . TABLE_PRODUCTS . " p" .
                " LEFT JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd ON pd.products_id = p.products_id" .
                " AND pd.language_id = " . (int)($languageId ?? 0) .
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

// Legacy class-name alias so companion plugins/templates that
// still reference the pre-rename name keep working.
if (!class_exists('JnsAdminSkinManager', false)) {
    class_alias('ZenxAdminSkinManager', 'JnsAdminSkinManager');
}
