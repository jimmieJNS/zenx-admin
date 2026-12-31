<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/**
 * zenX House Cleaning (data retention) - v1.0.54.
 *
 * One settings page (Tools > zenX House Cleaning) that decides how
 * long each module's old records stay in the working lists:
 * archive after X days, purge after Y days, purge on/off (OFF by
 * default - purging is destructive), export before purge on/off.
 * Settings live in the configuration table as ZENX_RETENTION_*.
 *
 * Safety rules, enforced in the eligibility queries themselves:
 *  - Nothing purges unless BOTH the master switch and that
 *    module's purge switch are on. Both default OFF.
 *  - Never purge: orders, order payments/refunds, Zen Books
 *    bills/payments/payroll, saved checks, house credit ledger,
 *    returns tied to a refund, converted quotes. Those tables are
 *    simply never touched here; refund/converted guards are also
 *    written into the returns/quotes queries.
 *  - When export-before-purge is on (default) the rows are written
 *    to a JSON export file first; if the export fails, that
 *    module's purge is skipped.
 *  - Every archive/purge/skip writes an audit row.
 *  - Dry-run counts are read-only SELECTs.
 *  - A run archives/purges at most BATCH_LIMIT records per module.
 *
 * "Archive" records the record in zenx_house_cleaning_archived so
 * module lists can hide it from the working view; the record
 * itself is not changed. Modules that are not installed (their
 * table is missing) show as not installed and are skipped.
 *
 * @license GNU General Public License v2.0
 */
class ZenxHouseCleaning
{
    public const BATCH_LIMIT = 500;

    private static ?array $modulesCache = null;
    private static array $columnCache = [];

    /**
     * All retention modules: built-ins plus any registered by other
     * installed plugins (see README "House Cleaning providers").
     * A provider registers either by returning an array from
     * zc_plugins/<Plugin>/<version>/admin/includes/extra_datafiles/
     * zenx_house_cleaning_provider.php (only read when that plugin
     * is enabled in plugin_control, so absent/disabled modules are
     * never queried), or from an observer on
     * NOTIFY_ZENX_HOUSE_CLEANING_PROVIDERS adding to $providers.
     */
    public static function modules(): array
    {
        if (self::$modulesCache !== null) { return self::$modulesCache; }
        $modules = self::builtinModules();
        foreach (self::registeredProviders() as $key => $def) {
            if (!isset($modules[$key])) { $modules[$key] = $def; }
        }
        return self::$modulesCache = $modules;
    }

    private static function registeredProviders(): array
    {
        $providers = [];
        // Observer hook (admin requests where the notifier exists).
        if (isset($GLOBALS['zco_notifier']) && is_object($GLOBALS['zco_notifier'])) {
            try { $GLOBALS['zco_notifier']->notify('NOTIFY_ZENX_HOUSE_CLEANING_PROVIDERS', [], $providers); } catch (Throwable $e) {}
        }
        // Provider files in enabled plugins (also works from cron).
        foreach (self::providerFiles() as $file) {
            try {
                $def = include $file;
                if (is_array($def)) {
                    // One provider, or a list of providers keyed by module key.
                    if (isset($def['table']) || isset($def['label'])) { $def = [$def['key'] ?? '' => $def]; }
                    foreach ($def as $k => $d) { if (is_array($d)) { $providers[(string)($d['key'] ?? $k)] = $d; } }
                }
            } catch (Throwable $e) {}
        }
        $out = [];
        foreach ($providers as $key => $def) {
            $clean = self::validateProvider((string)$key, is_array($def) ? $def : []);
            if ($clean !== null) { $out[$clean['key']] = $clean; }
        }
        return $out;
    }

    private static function providerFiles(): array
    {
        $root = defined('DIR_FS_CATALOG') ? rtrim((string)DIR_FS_CATALOG, '/') . '/zc_plugins' : '';
        if ($root === '' || !is_dir($root)) {
            // Class lives in zc_plugins/ZenxAdminSkin/<version>/admin/includes/classes/
            $guess = dirname(__DIR__, 5);
            $root = basename($guess) === 'zc_plugins' ? $guess : '';
        }
        if ($root === '' || !is_dir($root)) { return []; }
        $enabled = self::enabledPlugins();
        $files = [];
        foreach ((array)glob($root . '/*/*/admin/includes/extra_datafiles/zenx_house_cleaning_provider.php') as $file) {
            $parts = explode('/', str_replace('\\', '/', $file));
            $version = $parts[count($parts) - 5] ?? '';
            $plugin = $parts[count($parts) - 6] ?? '';
            if ($enabled !== null && !isset($enabled[strtolower($plugin) . '|' . strtolower($version)])) { continue; }
            $files[] = $file;
        }
        sort($files);
        return $files;
    }

    /** Enabled plugin folder|version set, or null when plugin_control is unavailable. */
    private static function enabledPlugins(): ?array
    {
        global $db;
        if (!isset($db) || !self::tableExists(self::prefix() . 'plugin_control')
            || !self::columnExists(self::prefix() . 'plugin_control', 'unique_key')
            || !self::columnExists(self::prefix() . 'plugin_control', 'status')) { return null; }
        $out = [];
        try {
            $r = $db->Execute("SELECT unique_key, version FROM " . self::prefix() . "plugin_control WHERE status=1");
            while (!$r->EOF) { $out[strtolower((string)$r->fields['unique_key']) . '|' . strtolower((string)($r->fields['version'] ?? ''))] = true; $r->MoveNext(); }
        } catch (Throwable $e) { return null; }
        return $out;
    }

    private static function validateProvider(string $key, array $def): ?array
    {
        $key = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', $key));
        if ($key === '' || strlen($key) > 24) { return null; }
        $ident = static fn($v) => is_string($v) && preg_match('/^[A-Za-z0-9_]+$/', $v) ? $v : null;
        $table = $ident($def['table'] ?? null);
        $id = $ident($def['id'] ?? null);
        if ($table === null || $id === null) { return null; }
        $cols = [];
        foreach ((array)($def['columns'] ?? []) as $c) { if ($ident($c)) { $cols[] = $c; } }
        $children = [];
        foreach ((array)($def['children'] ?? []) as $child) {
            if (is_array($child) && $ident($child[0] ?? null) && $ident($child[1] ?? null)) { $children[] = [$child[0], $child[1]]; }
        }
        $review = [];
        foreach (['reference','date','status','customer','amount','detail'] as $f) {
            $review[$f] = isset($def['review'][$f]) && is_string($def['review'][$f]) ? $def['review'][$f] : "''";
            if ($ident($review[$f])) { $cols[] = $review[$f]; }
        }
        $statuses = [];
        foreach ((array)($def['statuses'] ?? []) as $st) { if (is_string($st) && $st !== '') { $statuses[] = $st; } }
        $dateCols = [];
        foreach ((array)($def['date_columns'] ?? ['date_added']) as $c) { if ($ident($c)) { $dateCols[] = $c; $cols[] = $c; } }
        if ($dateCols === []) { $dateCols = ['date_added']; $cols[] = 'date_added'; }
        $statusCol = $ident($def['status_column'] ?? 'status') ?? 'status';
        if ($statuses !== []) { $cols[] = $statusCol; }
        return [
            'key' => $key,
            'label' => substr((string)($def['label'] ?? $key), 0, 80),
            'table' => $table, 'id' => $id,
            'archive' => max(0, (int)($def['archive'] ?? 365)),
            'purge' => max(0, (int)($def['purge'] ?? 1095)),
            'note' => substr((string)($def['note'] ?? 'Registered by its module.'), 0, 500),
            'provider' => true,
            'statuses' => $statuses, 'status_column' => $statusCol,
            'date_columns' => $dateCols,
            'extra_where' => is_string($def['extra_where'] ?? null) ? $def['extra_where'] : '',
            'never_purge_where' => is_string($def['never_purge_where'] ?? null) ? $def['never_purge_where'] : '',
            'where' => is_callable($def['where'] ?? null) ? $def['where'] : null,
            'columns' => array_values(array_unique(array_merge([$id], $cols))),
            'children' => $children,
            'review' => $review,
        ];
    }

    /** Built-in module definitions: label, table, id column, defaults, note. */
    private static function builtinModules(): array
    {
        return [
            'QUOTES' => [
                'label' => 'Quotes', 'table' => 'zenx_quote_quotes', 'id' => 'quote_id',
                'archive' => 365, 'purge' => 1095,
                'note' => 'Expired or declined quotes only. Drafts never sent purge after 1 year. Converted quotes (tied to an order) are never purged.',
            ],
            'RETURNS' => [
                'label' => 'Returns (RMA)', 'table' => 'zenx_rma_requests', 'id' => 'rma_id',
                'archive' => 1095, 'purge' => 2555,
                'note' => 'Finished returns only. A return tied to a refund, store credit or exchange is never purged.',
            ],
            'FRAUD' => [
                'label' => 'Fraud Guard', 'table' => 'zenx_fraud_flags', 'id' => 'flag_id',
                'archive' => 365, 'purge' => 1095,
                'note' => 'Cleared flags only. Open flags and the blocklist are never purged.',
            ],
            'CART' => [
                'label' => 'Cart Abandonment history', 'table' => 'zenx_abandoned_cart_history', 'id' => 'history_id',
                'archive' => 14, 'purge' => 14,
                'note' => 'Send history only, kept 14 days (the Cart Abandonment module already cleans this up itself).',
            ],
            'EXPIRY' => [
                'label' => 'Expiry batches', 'table' => 'zenx_adhesive_expiry_batches', 'id' => 'id',
                'archive' => 90, 'purge' => 365,
                'note' => 'Days count from the batch expiry date, and only batches already past expiry count. Default purge is 1 year after expiry.',
            ],
            'SAMPLE' => [
                'label' => 'Sample Orders', 'table' => 'zenx_sample_orders', 'id' => 'sample_order_id',
                'archive' => 365, 'purge' => 1095,
                'note' => 'Finished sample requests only (shipped, completed or cancelled).',
            ],
            'CHECKDRAFTS' => [
                'label' => 'Check drafts', 'table' => 'zenx_check_drafts', 'id' => 'draft_id',
                'archive' => 180, 'purge' => 365,
                'note' => 'Unfinished drafts only (draft or paused). Saved checks and deposited/cleared checks are never purged. Recurring schedules are manual only.',
            ],
            'LOGS' => [
                'label' => 'Logs (myDEBUG etc.)', 'table' => null, 'id' => null,
                'archive' => 30, 'purge' => 30,
                'note' => 'Log files in the store logs folder, by file age. Rotate at 30 days.',
            ],
            'DBCACHE' => [
                'label' => 'db_cache', 'table' => 'db_cache', 'id' => null,
                'archive' => 7, 'purge' => 7,
                'note' => 'Regenerable query cache. Safe to clear; it rebuilds itself. Default clears entries older than 7 days.',
            ],
        ];
    }

    public static function neverPurgeList(): array
    {
        return [
            'Orders',
            'Order payments and refunds',
            'Zen Books bills, payments and payroll',
            'Saved checks',
            'House credit ledger',
            'Returns tied to a refund',
            'Converted quotes (tied to an order)',
            'Fraud blocklist',
        ];
    }

    private static function prefix(): string
    {
        return defined('DB_PREFIX') ? (string)DB_PREFIX : '';
    }

    public static function auditTable(): string
    {
        return self::prefix() . 'zenx_house_cleaning_audit';
    }

    public static function archivedTable(): string
    {
        return self::prefix() . 'zenx_house_cleaning_archived';
    }

    public static function excludedTable(): string
    {
        return self::prefix() . 'zenx_house_cleaning_excluded';
    }

    public static function reviewedTable(): string
    {
        return self::prefix() . 'zenx_house_cleaning_reviewed';
    }

    /** Create audit + archived tables if missing (install/upgrade/page repair). */
    public static function ensureSchema(): void
    {
        global $db;
        if (!isset($db)) {
            return;
        }
        $db->Execute("CREATE TABLE IF NOT EXISTS " . self::auditTable() . " (
            audit_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            run_at DATETIME NOT NULL,
            actor VARCHAR(64) NOT NULL DEFAULT '',
            module VARCHAR(32) NOT NULL DEFAULT '',
            action VARCHAR(32) NOT NULL DEFAULT '',
            record_count INT NOT NULL DEFAULT 0,
            export_file VARCHAR(255) NOT NULL DEFAULT '',
            detail VARCHAR(255) NOT NULL DEFAULT '',
            PRIMARY KEY (audit_id),
            KEY idx_run_at (run_at)
        ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4");
        $db->Execute("CREATE TABLE IF NOT EXISTS " . self::archivedTable() . " (
            module VARCHAR(32) NOT NULL,
            record_id INT UNSIGNED NOT NULL,
            archived_at DATETIME NOT NULL,
            PRIMARY KEY (module, record_id)
        ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4");
        $db->Execute("CREATE TABLE IF NOT EXISTS " . self::excludedTable() . " (
            module VARCHAR(32) NOT NULL,
            kind VARCHAR(16) NOT NULL,
            record_key VARCHAR(191) NOT NULL,
            excluded_at DATETIME NOT NULL,
            actor VARCHAR(64) NOT NULL DEFAULT '',
            PRIMARY KEY (module, kind, record_key)
        ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4");
        $db->Execute("CREATE TABLE IF NOT EXISTS " . self::reviewedTable() . " (
            module VARCHAR(32) NOT NULL,
            kind VARCHAR(16) NOT NULL,
            record_key VARCHAR(191) NOT NULL,
            reviewed_at DATETIME NOT NULL,
            actor VARCHAR(64) NOT NULL DEFAULT '',
            PRIMARY KEY (module, kind, record_key)
        ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4");
    }

    public static function schemaOk(): bool
    {
        return self::tableExists(self::auditTable()) && self::tableExists(self::archivedTable()) && self::tableExists(self::excludedTable()) && self::tableExists(self::reviewedTable());
    }

    private static function tableExists(string $table): bool
    {
        global $db;
        if (!isset($db)) {
            return false;
        }
        try {
            $r = $db->Execute("SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='" . zen_db_input($table) . "'");
            return !$r->EOF && (int)$r->fields['c'] > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    private static function columnExists(string $table, string $column): bool
    {
        global $db;
        $cacheKey = $table . '.' . $column;
        if (isset(self::$columnCache[$cacheKey])) { return self::$columnCache[$cacheKey]; }
        if (!isset($db)) { return self::$columnCache[$cacheKey] = false; }
        try {
            $r = $db->Execute("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='"
                . zen_db_input($table) . "' AND COLUMN_NAME='" . zen_db_input($column) . "'");
            return self::$columnCache[$cacheKey] = (!$r->EOF && (int)$r->fields['c'] > 0);
        } catch (Throwable $e) {
            return self::$columnCache[$cacheKey] = false;
        }
    }

    /** Columns House Cleaning queries for a built-in module. Missing any = skip, never query. */
    private static function requiredColumns(string $key, array $def): array
    {
        if (!empty($def['provider'])) { return $def['columns'] ?? [$def['id']]; }
        $map = [
            'QUOTES' => ['quote_id','status','expiry_date','orders_id','last_modified','date_added','sent_date','quote_number','customer_name','customer_email','total','fulfillment'],
            'RETURNS' => ['rma_id','status','refund_amount','resolution','exchange_order_id','completed_date','last_modified','date_added','rma_number','customer_name','customer_email','items_total','orders_id'],
            'FRAUD' => ['flag_id','status','reviewed_at','last_modified','date_added','orders_id','customers_email','order_total','level','score'],
            'CART' => ['history_id','date_added','status','email_address','step','detail'],
            'EXPIRY' => ['id','expiry_date','products_id','status','batch_qty','expiry_label','location'],
            'SAMPLE' => ['sample_order_id','status','date_modified','date_added','customer_name','customer_email','total','fulfillment'],
            'CHECKDRAFTS' => ['draft_id','status','last_modified','date_added','draft_number','customer_name','payee_name','amount','memo'],
            'DBCACHE' => ['cache_entry_name','cache_entry_created'],
        ];
        return $map[$key] ?? [$def['id']];
    }

    /**
     * Installed = table exists AND every column we query exists.
     * Zen Cart dies on a bad-column query (dieOnErrors), so checking
     * the table alone is not enough for older/partial installs.
     * Returns [installed, reason] - reason: '', 'not installed',
     * or 'incomplete table (missing columns)'.
     */
    public static function moduleStatus(string $key): array
    {
        $def = self::modules()[$key] ?? null;
        if ($def === null) { return [false, 'not installed']; }
        if ($key === 'LOGS') {
            return self::logsDir() !== '' ? [true, ''] : [false, 'not installed'];
        }
        if ($def['table'] === null || !self::tableExists(self::prefix() . $def['table'])) {
            return [false, 'not installed'];
        }
        foreach (self::requiredColumns($key, $def) as $col) {
            if (!self::columnExists(self::prefix() . $def['table'], $col)) {
                return [false, 'incomplete table (missing columns) - skipped'];
            }
        }
        return [true, ''];
    }

    public static function moduleInstalled(string $key): bool
    {
        return self::moduleStatus($key)[0];
    }

    /** All settings with defaults applied. */
    public static function settings(): array
    {
        $out = ['master_enabled' => self::configValue('ZENX_RETENTION_ENABLED', '0') === '1', 'modules' => [],
            'review_per_page' => max(5, min(200, (int)self::configValue('ZENX_RETENTION_REVIEW_PER_PAGE', '25'))),
            'review_valid_days' => max(1, min(365, (int)self::configValue('ZENX_RETENTION_REVIEW_VALID_DAYS', '30'))),
            'require_review' => self::configValue('ZENX_RETENTION_REQUIRE_REVIEW', '1') === '1'];
        foreach (self::modules() as $key => $def) {
            $out['modules'][$key] = [
                'archive_days' => max(0, (int)self::configValue('ZENX_RETENTION_' . $key . '_ARCHIVE_DAYS', (string)$def['archive'])),
                'purge_days' => max(0, (int)self::configValue('ZENX_RETENTION_' . $key . '_PURGE_DAYS', (string)$def['purge'])),
                'purge_enabled' => self::configValue('ZENX_RETENTION_' . $key . '_PURGE_ENABLED', '0') === '1',
                'export_before_purge' => self::configValue('ZENX_RETENTION_' . $key . '_EXPORT_BEFORE_PURGE', '1') === '1',
            ];
        }
        return $out;
    }

    private static function configValue(string $key, string $default): string
    {
        if (defined($key)) {
            return (string)constant($key);
        }
        global $db;
        if (isset($db)) {
            try {
                $table = defined('TABLE_CONFIGURATION') ? TABLE_CONFIGURATION : self::prefix() . 'configuration';
                $r = $db->Execute("SELECT configuration_value FROM " . $table . " WHERE configuration_key='" . zen_db_input($key) . "' LIMIT 1");
                if (!$r->EOF) {
                    return (string)$r->fields['configuration_value'];
                }
            } catch (Throwable $e) {
            }
        }
        return $default;
    }

    /** Seed every ZENX_RETENTION_* key with its default if missing. Never overwrites. */
    public static function seedConfig(): void
    {
        global $db;
        if (!isset($db)) {
            return;
        }
        $table = defined('TABLE_CONFIGURATION') ? TABLE_CONFIGURATION : self::prefix() . 'configuration';
        if (!self::tableExists($table) || !self::columnExists($table, 'configuration_key')) { return; }
        $g = $db->Execute("SELECT configuration_group_id FROM " . $table . " WHERE configuration_key='STORE_NAME'");
        $groupId = !$g->EOF ? (int)$g->fields['configuration_group_id'] : 1;
        $rows = ['ZENX_RETENTION_ENABLED' => ['zenX House Cleaning runner on', '0'],
            'ZENX_RETENTION_REVIEW_PER_PAGE' => ['House Cleaning review records per page', '25'],
            'ZENX_RETENTION_REVIEW_VALID_DAYS' => ['House Cleaning purge review valid days', '30'],
            'ZENX_RETENTION_REQUIRE_REVIEW' => ['House Cleaning require review before purge', '1']];
        foreach (self::modules() as $key => $def) {
            $rows['ZENX_RETENTION_' . $key . '_ARCHIVE_DAYS'] = ['House Cleaning ' . $def['label'] . ' archive after days', (string)$def['archive']];
            $rows['ZENX_RETENTION_' . $key . '_PURGE_DAYS'] = ['House Cleaning ' . $def['label'] . ' purge after days', (string)$def['purge']];
            $rows['ZENX_RETENTION_' . $key . '_PURGE_ENABLED'] = ['House Cleaning ' . $def['label'] . ' purge enabled', '0'];
            $rows['ZENX_RETENTION_' . $key . '_EXPORT_BEFORE_PURGE'] = ['House Cleaning ' . $def['label'] . ' export before purge', '1'];
        }
        foreach ($rows as $key => [$title, $default]) {
            $q = $db->Execute("SELECT configuration_id FROM " . $table . " WHERE configuration_key='" . zen_db_input($key) . "'");
            if ($q->EOF) {
                $db->Execute("INSERT INTO " . $table . " (configuration_title, configuration_key, configuration_value,"
                    . " configuration_description, configuration_group_id, sort_order, last_modified, date_added, use_function, set_function)"
                    . " VALUES ('" . zen_db_input($title) . "', '" . zen_db_input($key) . "', '" . zen_db_input($default) . "',"
                    . " 'Set in Tools > zenX House Cleaning. Default: " . zen_db_input($default) . "', " . $groupId . ", 910, now(), now(), NULL, NULL)");
            }
        }
    }

    public static function removeConfig(): void
    {
        global $db;
        if (!isset($db)) {
            return;
        }
        $table = defined('TABLE_CONFIGURATION') ? TABLE_CONFIGURATION : self::prefix() . 'configuration';
        if (!self::tableExists($table) || !self::columnExists($table, 'configuration_key')) { return; }
        $db->Execute("DELETE FROM " . $table . " WHERE configuration_key LIKE 'ZENX\\_RETENTION\\_%'");
    }

    /** Save settings from the page. $values: master_enabled + per-module arrays. */
    public static function saveSettings(array $values): void
    {
        global $db;
        if (!isset($db)) {
            return;
        }
        self::seedConfig();
        $table = defined('TABLE_CONFIGURATION') ? TABLE_CONFIGURATION : self::prefix() . 'configuration';
        $set = static function (string $key, string $value) use ($db, $table): void {
            $db->Execute("UPDATE " . $table . " SET configuration_value='" . zen_db_input($value)
                . "', last_modified=now() WHERE configuration_key='" . zen_db_input($key) . "'");
        };
        $set('ZENX_RETENTION_ENABLED', !empty($values['master_enabled']) ? '1' : '0');
        if (isset($values['review_per_page'])) { $set('ZENX_RETENTION_REVIEW_PER_PAGE', (string)max(5, min(200, (int)$values['review_per_page']))); }
        if (isset($values['review_valid_days'])) { $set('ZENX_RETENTION_REVIEW_VALID_DAYS', (string)max(1, min(365, (int)$values['review_valid_days']))); }
        if (isset($values['require_review'])) { $set('ZENX_RETENTION_REQUIRE_REVIEW', !empty($values['require_review']) ? '1' : '0'); }
        foreach (self::modules() as $key => $def) {
            if (!isset($values['modules'][$key]) || !self::moduleInstalled($key)) { continue; }
            $m = is_array($values['modules'][$key]) ? $values['modules'][$key] : [];
            $set('ZENX_RETENTION_' . $key . '_ARCHIVE_DAYS', (string)max(0, min(36500, (int)($m['archive_days'] ?? $def['archive']))));
            $set('ZENX_RETENTION_' . $key . '_PURGE_DAYS', (string)max(0, min(36500, (int)($m['purge_days'] ?? $def['purge']))));
            $set('ZENX_RETENTION_' . $key . '_PURGE_ENABLED', !empty($m['purge_enabled']) ? '1' : '0');
            $set('ZENX_RETENTION_' . $key . '_EXPORT_BEFORE_PURGE', !empty($m['export_before_purge']) ? '1' : '0');
        }
    }

    /**
     * Eligibility WHERE for a module/kind, or null when the module
     * has no table here (logs / db_cache handled separately).
     * $days is the archive or purge age for this run.
     */
    private static function eligibleWhere(string $key, string $kind, int $days): ?string
    {
        $cut = "DATE_SUB(NOW(), INTERVAL " . max(0, $days) . " DAY)";
        $def = self::modules()[$key] ?? null;
        if ($def !== null && !empty($def['provider'])) {
            if (is_callable($def['where'] ?? null)) {
                $where = ($def['where'])($kind, max(0, $days));
                return is_string($where) && $where !== '' ? '(' . $where . ')' : '1=0';
            }
            $parts = [];
            if (($def['statuses'] ?? []) !== []) {
                $parts[] = $def['status_column'] . " IN (" . implode(',', array_map(static fn($v) => "'" . zen_db_input($v) . "'", $def['statuses'])) . ")";
            }
            $dateExpr = count($def['date_columns']) > 1 ? 'COALESCE(' . implode(', ', $def['date_columns']) . ')' : $def['date_columns'][0];
            $parts[] = $dateExpr . ' < ' . $cut;
            if (($def['extra_where'] ?? '') !== '') { $parts[] = '(' . $def['extra_where'] . ')'; }
            if ($kind === 'purge' && ($def['never_purge_where'] ?? '') !== '') { $parts[] = 'NOT (' . $def['never_purge_where'] . ')'; }
            return implode(' AND ', $parts);
        }
        switch ($key) {
            case 'QUOTES':
                $finished = "((status='declined') OR (status IN ('sent','viewed','new') AND expiry_date IS NOT NULL AND expiry_date < NOW()))"
                    . " AND status <> 'converted' AND (orders_id IS NULL OR orders_id = 0)"
                    . " AND COALESCE(last_modified, date_added) < " . $cut;
                if ($kind === 'purge') {
                    $draftDays = min(365, max(0, $days));
                    $finished = "((" . $finished . ") OR (status='draft' AND sent_date IS NULL"
                        . " AND (orders_id IS NULL OR orders_id = 0)"
                        . " AND COALESCE(last_modified, date_added) < DATE_SUB(NOW(), INTERVAL " . $draftDays . " DAY)))";
                }
                return $finished;
            case 'RETURNS':
                return "status IN ('completed','denied','closed','cancelled','canceled')"
                    . " AND (refund_amount IS NULL OR refund_amount = 0)"
                    . " AND (resolution IS NULL OR resolution NOT IN ('refund','store_credit','exchange'))"
                    . " AND (exchange_order_id IS NULL OR exchange_order_id = 0)"
                    . " AND COALESCE(completed_date, last_modified, date_added) < " . $cut;
            case 'FRAUD':
                return "status='cleared' AND COALESCE(reviewed_at, last_modified, date_added) < " . $cut;
            case 'CART':
                return "date_added < " . $cut;
            case 'EXPIRY':
                return "expiry_date IS NOT NULL AND expiry_date < CURDATE()"
                    . " AND expiry_date < DATE_SUB(CURDATE(), INTERVAL " . max(0, $days) . " DAY)";
            case 'SAMPLE':
                return "status IN ('shipped','completed','cancelled','canceled','closed')"
                    . " AND COALESCE(date_modified, date_added) < " . $cut;
            case 'CHECKDRAFTS':
                return "status IN ('draft','paused')"
                    . " AND COALESCE(last_modified, date_added) < " . $cut;
        }
        return null;
    }

    private static function logsDir(): string
    {
        if (defined('DIR_FS_LOGS') && is_dir((string)DIR_FS_LOGS)) {
            return (string)DIR_FS_LOGS;
        }
        // CLI/cron bootstrap may not define DIR_FS_LOGS.
        if (defined('DIR_FS_CATALOG') && is_dir(DIR_FS_CATALOG . 'logs')) {
            return DIR_FS_CATALOG . 'logs/';
        }
        return '';
    }

    private static function logFilesOlderThan(int $days): array
    {
        $dir = self::logsDir();
        if ($dir === '' || !is_dir($dir)) {
            return [];
        }
        $cutoff = time() - max(0, $days) * 86400;
        $out = [];
        foreach ((array)scandir($dir) as $name) {
            if ($name === '.' || $name === '..' || substr($name, -4) !== '.log') {
                continue;
            }
            $path = rtrim($dir, '/') . '/' . $name;
            if (is_file($path) && (int)filemtime($path) < $cutoff) {
                $out[] = $path;
            }
        }
        sort($out);
        return $out;
    }

    private static function countWhere(string $table, string $where): int
    {
        global $db;
        try {
            $r = $db->Execute("SELECT COUNT(*) AS c FROM " . $table . " WHERE " . $where);
            return !$r->EOF ? (int)$r->fields['c'] : 0;
        } catch (Throwable $e) {
            return 0;
        }
    }

    /** Read-only dry-run: per module installed/total/archive/purge counts. */
    public static function dryRun(): array
    {
        $settings = self::settings();
        $out = [];
        foreach (self::modules() as $key => $def) {
            $s = $settings['modules'][$key];
            [$installed, $reason] = self::moduleStatus($key);
            $row = ['installed' => $installed, 'reason' => $reason, 'total' => 0, 'archive' => 0, 'purge' => 0, 'already_archived' => 0];
            if ($key === 'LOGS' && $installed) {
                $row['total'] = count(self::logFilesOlderThan(0));
                $row['archive'] = count(self::logFilesOlderThan($s['archive_days']));
                $row['purge'] = count(self::logFilesOlderThan($s['purge_days']));
            } elseif ($installed && $def['table'] !== null) {
                $table = self::prefix() . $def['table'];
                $row['total'] = self::countWhere($table, '1=1');
                if ($key === 'DBCACHE') {
                    $row['archive'] = self::countWhere($table, 'cache_entry_created < UNIX_TIMESTAMP() - ' . ($s['archive_days'] * 86400));
                    $row['purge'] = self::countWhere($table, 'cache_entry_created < UNIX_TIMESTAMP() - ' . ($s['purge_days'] * 86400));
                } else {
                    $row['archive'] = self::countWhere($table, (string)self::eligibleWhere($key, 'archive', $s['archive_days']));
                    $row['purge'] = self::countWhere($table, (string)self::eligibleWhere($key, 'purge', $s['purge_days']));
                    if (self::tableExists(self::archivedTable())) {
                        $row['already_archived'] = self::countWhere(self::archivedTable(), "module='" . zen_db_input($key) . "'");
                    }
                }
            }
            $out[$key] = $row;
        }
        return $out;
    }

    private static function eligibleIds(string $key, string $kind, int $days, int $limit): array
    {
        global $db;
        $def = self::modules()[$key];
        if ($def['table'] === null || $def['id'] === null || !self::moduleInstalled($key)) {
            return [];
        }
        $ids = [];
        try {
            $r = $db->Execute("SELECT " . $def['id'] . " AS id FROM " . self::prefix() . $def['table']
                . " WHERE " . self::eligibleWhere($key, $kind, $days)
                . " ORDER BY " . $def['id'] . " ASC LIMIT " . max(1, $limit));
            while (!$r->EOF) {
                $ids[] = (int)$r->fields['id'];
                $r->MoveNext();
            }
        } catch (Throwable $e) {
        }
        return $ids;
    }

    private static function exportDir(): string
    {
        $logs = self::logsDir();
        $base = $logs !== '' ? rtrim($logs, '/') : sys_get_temp_dir();
        return $base . '/zenx_house_cleaning';
    }

    /** Write rows about to be purged to a JSON export. Returns path or '' on failure. */
    private static function exportBeforePurge(string $key, array $ids): string
    {
        global $db;
        $def = self::modules()[$key];
        $dir = self::exportDir();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return '';
        }
        if (!file_exists($dir . '/index.html')) {
            @file_put_contents($dir . '/index.html', '');
        }
        $rows = [];
        if ($key === 'LOGS') {
            $rows = array_map(static fn($p) => ['file' => basename($p), 'bytes' => (int)@filesize($p)], $ids);
        } elseif ($key === 'DBCACHE') {
            $rows = [['note' => 'db_cache is regenerable; entries older than the purge age were cleared.']];
        } elseif ($def['table'] !== null && $def['id'] !== null && $ids !== [] && self::moduleInstalled($key)) {
            try {
                $r = $db->Execute("SELECT * FROM " . self::prefix() . $def['table']
                    . " WHERE " . $def['id'] . " IN (" . implode(',', array_map('intval', $ids)) . ")");
                while (!$r->EOF) {
                    $row = $r->fields;
                    unset($row['access_token']);
                    $rows[] = $row;
                    $r->MoveNext();
                }
            } catch (Throwable $e) {
                return '';
            }
        }
        $file = $dir . '/purge-' . strtolower($key) . '-' . date('Ymd-His') . '.json';
        $json = json_encode(['module' => $key, 'exported_at' => date('c'), 'count' => count($rows), 'rows' => $rows], JSON_PRETTY_PRINT);
        if ($json === false || @file_put_contents($file, $json) === false) {
            return '';
        }
        return $file;
    }

    public static function audit(string $actor, string $module, string $action, int $count, string $exportFile, string $detail): void
    {
        global $db;
        if (!isset($db) || !self::tableExists(self::auditTable())) {
            return;
        }
        try {
            $db->Execute("INSERT INTO " . self::auditTable() . " (run_at, actor, module, action, record_count, export_file, detail) VALUES (now(), '"
                . zen_db_input(substr($actor, 0, 64)) . "', '" . zen_db_input($module) . "', '" . zen_db_input($action) . "', "
                . $count . ", '" . zen_db_input(basename($exportFile)) . "', '" . zen_db_input(substr($detail, 0, 255)) . "')");
        } catch (Throwable $e) {
        }
    }

    public static function recentAudit(int $limit = 25): array
    {
        global $db;
        $out = [];
        if (!isset($db) || !self::tableExists(self::auditTable())) {
            return $out;
        }
        try {
            $r = $db->Execute("SELECT run_at, actor, module, action, record_count, export_file, detail FROM "
                . self::auditTable() . " ORDER BY audit_id DESC LIMIT " . max(1, $limit));
            while (!$r->EOF) {
                $out[] = $r->fields;
                $r->MoveNext();
            }
        } catch (Throwable $e) {
        }
        return $out;
    }

    private static function purgeModule(string $key, array $ids, int $purgeDays): int
    {
        global $db;
        $prefix = self::prefix();
        if ($key === 'LOGS') {
            $deleted = 0;
            foreach ($ids as $path) {
                if (is_string($path) && substr($path, -4) === '.log' && @unlink($path)) {
                    $deleted++;
                }
            }
            return $deleted;
        }
        if ($key === 'DBCACHE') {
            if (!self::moduleInstalled($key)) { return 0; }
            if ($ids !== []) {
                $names = implode(',', array_map(static fn($v) => "'" . zen_db_input((string)$v) . "'", $ids));
                $before = self::countWhere($prefix . 'db_cache', "cache_entry_name IN (" . $names . ") AND cache_entry_created < UNIX_TIMESTAMP() - " . ($purgeDays * 86400));
                $db->Execute("DELETE FROM " . $prefix . "db_cache WHERE cache_entry_name IN (" . $names . ") AND cache_entry_created < UNIX_TIMESTAMP() - " . ($purgeDays * 86400));
                return $before;
            }
            $before = self::countWhere($prefix . 'db_cache', 'cache_entry_created < UNIX_TIMESTAMP() - ' . ($purgeDays * 86400));
            $db->Execute("DELETE FROM " . $prefix . "db_cache WHERE cache_entry_created < UNIX_TIMESTAMP() - " . ($purgeDays * 86400));
            return $before;
        }
        if ($ids === []) {
            return 0;
        }
        $in = '(' . implode(',', array_map('intval', $ids)) . ')';
        $children = [
            'QUOTES' => [['zenx_quote_items', 'quote_id'], ['zenx_quote_history', 'quote_id'], ['zenx_quote_versions', 'quote_id'], ['zenx_quote_reminders', 'quote_id']],
            'RETURNS' => [['zenx_rma_items', 'rma_id'], ['zenx_rma_history', 'rma_id']],
            'SAMPLE' => [['zenx_sample_order_items', 'sample_order_id']],
        ];
        $def0 = self::modules()[$key];
        if (!self::moduleInstalled($key)) { return 0; }
        foreach (($children[$key] ?? $def0['children'] ?? []) as [$table, $col]) {
            if (self::tableExists($prefix . $table) && self::columnExists($prefix . $table, $col)) {
                $db->Execute("DELETE FROM " . $prefix . $table . " WHERE " . $col . " IN " . $in);
            }
        }
        $def = self::modules()[$key];
        // Re-check eligibility at delete time so a record that changed
        // state since selection (e.g. a quote just converted) survives.
        $db->Execute("DELETE FROM " . $prefix . $def['table'] . " WHERE " . $def['id'] . " IN " . $in
            . " AND (" . self::eligibleWhere($key, 'purge', $purgeDays) . ")");
        if (self::tableExists(self::archivedTable())) {
            $db->Execute("DELETE FROM " . self::archivedTable() . " WHERE module='" . zen_db_input($key) . "' AND record_id IN " . $in);
        }
        return count($ids);
    }

    /** Display columns per module: reference/date/status/customer/amount/detail SQL expressions. */
    private static function reviewColumns(string $key): array
    {
        $def = self::modules()[$key] ?? null;
        if ($def !== null && !empty($def['provider'])) {
            $r = $def['review'];
            return [$r['reference'], $r['date'], $r['status'], $r['customer'], $r['amount'], $r['detail']];
        }
        switch ($key) {
            case 'QUOTES': return ['quote_number', 'COALESCE(last_modified, date_added)', 'status', "CONCAT_WS(' ', customer_name, customer_email)", 'total', 'fulfillment'];
            case 'RETURNS': return ['rma_number', 'COALESCE(completed_date, last_modified, date_added)', 'status', "CONCAT_WS(' ', customer_name, customer_email)", 'items_total', "CONCAT_WS(' ', resolution, CONCAT('order ', orders_id))"];
            case 'FRAUD': return ["CONCAT('order ', orders_id)", 'COALESCE(reviewed_at, last_modified, date_added)', 'status', 'customers_email', 'order_total', "CONCAT_WS(' ', level, CONCAT('score ', score))"];
            case 'CART': return ['history_id', 'date_added', 'status', 'email_address', "''", "CONCAT_WS(' ', step, detail)"];
            case 'EXPIRY': return ["CONCAT('product ', products_id)", 'expiry_date', 'status', "''", 'batch_qty', "CONCAT_WS(' ', expiry_label, location)"];
            case 'SAMPLE': return ['sample_order_id', 'COALESCE(date_modified, date_added)', 'status', "CONCAT_WS(' ', customer_name, customer_email)", 'total', 'fulfillment'];
            case 'CHECKDRAFTS': return ['draft_number', 'COALESCE(last_modified, date_added)', 'status', "CONCAT_WS(' ', customer_name, payee_name)", 'amount', 'memo'];
        }
        return ["''", "''", "''", "''", "''", "''"];
    }

    private static function excludedKeys(string $key, string $kind): array
    {
        global $db; $out = [];
        if (!isset($db) || !self::tableExists(self::excludedTable())) { return $out; }
        try {
            $r = $db->Execute("SELECT record_key FROM " . self::excludedTable() . " WHERE module='" . zen_db_input($key) . "' AND kind='" . zen_db_input($kind) . "'");
            while (!$r->EOF) { $out[(string)$r->fields['record_key']] = true; $r->MoveNext(); }
        } catch (Throwable $e) {}
        return $out;
    }

    private static function reviewedKeys(string $key, string $kind): array
    {
        global $db; $out = [];
        if (!isset($db) || !self::tableExists(self::reviewedTable())) { return $out; }
        $valid = self::settings()['review_valid_days'];
        try {
            $r = $db->Execute("SELECT record_key FROM " . self::reviewedTable() . " WHERE module='" . zen_db_input($key) . "' AND kind='" . zen_db_input($kind)
                . "' AND reviewed_at >= DATE_SUB(NOW(), INTERVAL " . $valid . " DAY)");
            while (!$r->EOF) { $out[(string)$r->fields['record_key']] = true; $r->MoveNext(); }
        } catch (Throwable $e) {}
        return $out;
    }

    /**
     * Exact records that would archive/purge today, paginated + searchable.
     * Returns rows + total (matching search) + eligible total.
     */
    public static function reviewRecords(string $key, string $kind, string $search = '', int $page = 1, int $perPage = 25): array
    {
        global $db;
        $kind = $kind === 'purge' ? 'purge' : 'archive';
        $perPage = max(5, min(5000, $perPage));
        $page = max(1, $page);
        if (!isset(self::modules()[$key])) { return ['rows'=>[],'total'=>0,'eligible_total'=>0,'page'=>1,'pages'=>1,'per_page'=>$perPage,'days'=>0]; }
        $settings = self::settings();
        $days = $kind === 'purge' ? $settings['modules'][$key]['purge_days'] : $settings['modules'][$key]['archive_days'];
        $excluded = self::excludedKeys($key, $kind);
        $reviewed = self::reviewedKeys($key, $kind);
        $rows = [];
        if ($key === 'LOGS') {
            foreach (self::logFilesOlderThan($days) as $path) {
                $name = basename($path);
                $rows[] = ['record_key' => $name, 'reference' => $name, 'date' => date('Y-m-d H:i:s', (int)filemtime($path)),
                    'status' => 'log file', 'customer' => '', 'amount' => '', 'detail' => number_format((int)@filesize($path)) . ' bytes'];
            }
        } elseif ($key === 'DBCACHE') {
            if (isset($db) && self::moduleInstalled('DBCACHE')) {
                try {
                    $r = $db->Execute("SELECT cache_entry_name, cache_entry_created FROM " . self::prefix() . "db_cache"
                        . " WHERE cache_entry_created < UNIX_TIMESTAMP() - " . ($days * 86400) . " ORDER BY cache_entry_created ASC");
                    while (!$r->EOF) {
                        $rows[] = ['record_key' => (string)$r->fields['cache_entry_name'], 'reference' => (string)$r->fields['cache_entry_name'],
                            'date' => date('Y-m-d H:i:s', (int)$r->fields['cache_entry_created']), 'status' => 'cache entry',
                            'customer' => '', 'amount' => '', 'detail' => 'Regenerable query cache'];
                        $r->MoveNext();
                    }
                } catch (Throwable $e) {}
            }
        } else {
            $def = self::modules()[$key];
            if (isset($db) && $def['table'] !== null && $def['id'] !== null && self::moduleInstalled($key)) {
                [$ref, $date, $status, $customer, $amount, $detail] = self::reviewColumns($key);
                try {
                    $r = $db->Execute("SELECT " . $def['id'] . " AS rid, (" . $ref . ") AS reference, (" . $date . ") AS rdate,"
                        . " (" . $status . ") AS status, (" . $customer . ") AS customer, (" . $amount . ") AS amount, (" . $detail . ") AS detail"
                        . " FROM " . self::prefix() . $def['table'] . " WHERE " . self::eligibleWhere($key, $kind, $days)
                        . " ORDER BY " . $def['id'] . " ASC");
                    while (!$r->EOF) {
                        $rows[] = ['record_key' => (string)(int)$r->fields['rid'], 'reference' => (string)($r->fields['reference'] ?? ''),
                            'date' => (string)($r->fields['rdate'] ?? ''), 'status' => (string)($r->fields['status'] ?? ''),
                            'customer' => trim((string)($r->fields['customer'] ?? '')), 'amount' => (string)($r->fields['amount'] ?? ''),
                            'detail' => trim((string)($r->fields['detail'] ?? ''))];
                        $r->MoveNext();
                    }
                } catch (Throwable $e) {}
            }
        }
        $eligibleTotal = count($rows);
        if ($search !== '') {
            $needle = strtolower($search);
            $rows = array_values(array_filter($rows, static function ($row) use ($needle) {
                return strpos(strtolower(implode(' ', $row)), $needle) !== false;
            }));
        }
        $total = count($rows);
        foreach ($rows as &$row) {
            $row['excluded'] = isset($excluded[$row['record_key']]);
            $row['reviewed'] = isset($reviewed[$row['record_key']]);
        }
        unset($row);
        $pages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $pages);
        return ['rows' => array_slice($rows, ($page - 1) * $perPage, $perPage), 'total' => $total,
            'eligible_total' => $eligibleTotal, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage, 'days' => $days];
    }

    /** Include/exclude exact records from archive/purge. Excluded records are never touched. */
    public static function setExcluded(string $key, string $kind, array $recordKeys, bool $excluded, string $actor): int
    {
        global $db;
        if (!isset($db)) { return 0; }
        self::ensureSchema();
        $kind = $kind === 'purge' ? 'purge' : 'archive';
        $n = 0;
        foreach ($recordKeys as $rk) {
            $rk = substr((string)$rk, 0, 255);
            if ($rk === '') { continue; }
            if ($excluded) {
                $db->Execute("INSERT INTO " . self::excludedTable() . " (module, kind, record_key, excluded_at, actor) VALUES ('"
                    . zen_db_input($key) . "', '" . zen_db_input($kind) . "', '" . zen_db_input($rk) . "', now(), '" . zen_db_input(substr($actor,0,64)) . "')"
                    . " ON DUPLICATE KEY UPDATE excluded_at=now(), actor=VALUES(actor)");
                // Excluding also cancels any earlier review confirmation for it.
                $db->Execute("DELETE FROM " . self::reviewedTable() . " WHERE module='" . zen_db_input($key) . "' AND kind='" . zen_db_input($kind) . "' AND record_key='" . zen_db_input($rk) . "'");
            } else {
                $db->Execute("DELETE FROM " . self::excludedTable() . " WHERE module='" . zen_db_input($key) . "' AND kind='" . zen_db_input($kind) . "' AND record_key='" . zen_db_input($rk) . "'");
            }
            $n++;
        }
        self::audit($actor, $key, $excluded ? 'exclude' : 'include', $n, '', ($excluded ? 'Excluded from ' : 'Included back into ') . $kind . ' after review.');
        return $n;
    }

    /** Mark exact purge records as reviewed/confirmed. Only these may purge. */
    public static function confirmReviewed(string $key, array $recordKeys, string $actor): int
    {
        global $db;
        if (!isset($db)) { return 0; }
        self::ensureSchema();
        $excluded = self::excludedKeys($key, 'purge');
        $n = 0;
        foreach ($recordKeys as $rk) {
            $rk = substr((string)$rk, 0, 255);
            if ($rk === '' || isset($excluded[$rk])) { continue; }
            $db->Execute("INSERT INTO " . self::reviewedTable() . " (module, kind, record_key, reviewed_at, actor) VALUES ('"
                . zen_db_input($key) . "', 'purge', '" . zen_db_input($rk) . "', now(), '" . zen_db_input(substr($actor,0,64)) . "')"
                . " ON DUPLICATE KEY UPDATE reviewed_at=now(), actor=VALUES(actor)");
            $n++;
        }
        self::audit($actor, $key, 'review-confirm', $n, '', 'Purge list reviewed and confirmed; only these records may purge.');
        return $n;
    }

    /**
     * Scheduled/manual runner. Does nothing unless the master switch
     * is on; purging additionally needs each module's purge switch.
     * Returns a per-module summary for display/logging.
     */
    public static function run(string $actor = 'cron'): array
    {
        global $db;
        $settings = self::settings();
        $summary = ['master_enabled' => $settings['master_enabled'], 'modules' => []];
        if (!$settings['master_enabled']) {
            self::audit($actor, 'ALL', 'skipped', 0, '', 'Master switch off; nothing archived or purged.');
            return $summary;
        }
        self::ensureSchema();
        foreach (self::modules() as $key => $def) {
            $s = $settings['modules'][$key];
            $result = ['archived' => 0, 'purged' => 0, 'export_file' => '', 'note' => ''];
            if (!self::moduleInstalled($key)) {
                $result['note'] = self::moduleStatus($key)[1] . '.';
                $summary['modules'][$key] = $result;
                continue;
            }
            // Archive step (record modules only).
            if ($def['id'] !== null) {
                $exclA = self::excludedKeys($key, 'archive');
                $ids = array_values(array_filter(self::eligibleIds($key, 'archive', $s['archive_days'], self::BATCH_LIMIT),
                    static fn($id) => !isset($exclA[(string)$id])));
                foreach ($ids as $id) {
                    $db->Execute("INSERT IGNORE INTO " . self::archivedTable()
                        . " (module, record_id, archived_at) VALUES ('" . zen_db_input($key) . "', " . $id . ", now())");
                }
                $result['archived'] = count($ids);
                if ($ids !== []) {
                    self::audit($actor, $key, 'archive', count($ids), '', 'Archived after ' . $s['archive_days'] . ' days.');
                }
            }
            // Purge step: only when this module's purge switch is on.
            if ($s['purge_enabled']) {
                if ($key === 'LOGS') {
                    $targets = array_slice(self::logFilesOlderThan($s['purge_days']), 0, self::BATCH_LIMIT);
                    $targetKeys = array_map(static fn($path) => basename((string)$path), $targets);
                } elseif ($key === 'DBCACHE') {
                    $targets = array_column(self::reviewRecords($key, 'purge', '', 1, self::BATCH_LIMIT)['rows'], 'record_key');
                    $targetKeys = $targets;
                } else {
                    $targets = self::eligibleIds($key, 'purge', $s['purge_days'], self::BATCH_LIMIT);
                    $targetKeys = array_map(static fn($id) => (string)$id, $targets);
                }
                // Review gate: excluded records never purge; with require-review
                // on (default) only exact records confirmed on Review records purge.
                $exclP = self::excludedKeys($key, 'purge');
                $revP = self::reviewedKeys($key, 'purge');
                $kept = []; $skippedUnreviewed = 0;
                foreach ($targets as $i => $target) {
                    $rk = $targetKeys[$i];
                    if (isset($exclP[$rk])) { continue; }
                    if (!empty($settings['require_review']) && !isset($revP[$rk])) { $skippedUnreviewed++; continue; }
                    $kept[] = $target;
                }
                $targets = $kept;
                if ($skippedUnreviewed > 0) {
                    $result['note'] = $skippedUnreviewed . ' purge record(s) skipped: not reviewed/confirmed yet.';
                    self::audit($actor, $key, 'purge-skipped-unreviewed', $skippedUnreviewed, '', 'Purge skipped: records not confirmed on Review records.');
                }
                $hasWork = $targets !== [];
                if ($hasWork) {
                    if ($s['export_before_purge']) {
                        $result['export_file'] = self::exportBeforePurge($key, $targets);
                        if ($result['export_file'] === '') {
                            $result['note'] = 'Export failed; purge skipped.';
                            self::audit($actor, $key, 'purge-skipped', 0, '', 'Export before purge failed; nothing deleted.');
                            $summary['modules'][$key] = $result;
                            continue;
                        }
                    }
                    $result['purged'] = self::purgeModule($key, $targets, $s['purge_days']);
                    if (self::tableExists(self::reviewedTable())) {
                        $rkList = $key === 'LOGS' ? array_map(static fn($path) => basename((string)$path), $targets) : array_map(static fn($v) => (string)$v, $targets);
                        if ($rkList !== []) {
                            $db->Execute("DELETE FROM " . self::reviewedTable() . " WHERE module='" . zen_db_input($key) . "' AND kind='purge' AND record_key IN ("
                                . implode(',', array_map(static fn($v) => "'" . zen_db_input($v) . "'", $rkList)) . ")");
                        }
                    }
                    self::audit($actor, $key, 'purge', $result['purged'], $result['export_file'],
                        'Purged after ' . $s['purge_days'] . ' days' . ($s['export_before_purge'] ? ' (export first).' : ' (export off).'));
                }
            }
            $summary['modules'][$key] = $result;
        }
        return $summary;
    }
}
