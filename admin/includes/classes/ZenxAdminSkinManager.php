<?php
/**
 * zenX Admin - per-admin skin preferences.
 * @license GNU General Public License v2.0
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
class ZenxAdminSkinManager
{
    /** False when the last savePrefs() could not write the settings row. */
    public static $lastSaveOk = true;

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

    /**
     * Table / page heading style choices (per-admin). 'theme' is
     * the original look: the blue primary-to-accent gradient bar
     * over table headings, panel headings and page headings. The
     * other styles use the heading colour below, set separately
     * from the header/topbar style and the theme colours.
     */
    public static function headingStyles(): array
    {
        return ['theme' => 'Theme', 'gradient' => 'Gradient', 'solid' => 'Solid',
                'glass' => 'Glass', 'minimal' => 'Minimal', 'dark' => 'Dark'];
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
                'login_background' => 'splash', 'topbar_style' => 'gradient',
                'heading_style' => 'theme', 'heading_color' => '', 'favorites' => []];
    }

    /**
     * Create / migrate the preferences table. Idempotent and
     * non-destructive: CREATE TABLE IF NOT EXISTS, then add only the
     * columns that are missing (existing rows keep their saved
     * preferences; new columns take their defaults).
     *
     * Called from the installer's executeInstall() and executeUpgrade(),
     * and from the settings page's Repair button - never on page loads. Ordinary admin page loads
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
            'heading_style' => "varchar(16) NOT NULL DEFAULT 'theme'",
            'heading_color' => "varchar(7) NOT NULL DEFAULT ''",
            'favorites' => 'text',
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

    /** Is the settings table there with every column the save needs? */
    public static function schemaOk(): bool
    {
        return self::prefsColumnsExist(['admin_id', 'enabled', 'preset', 'primary_color',
            'accent_color', 'mode', 'cards', 'stock_widgets', 'panels', 'panel_style', 'widgets',
            'menu_position', 'login_background', 'topbar_style', 'heading_style', 'heading_color',
            'favorites', 'date_modified']);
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


    /**
     * Normalize a favorites list (array, or its stored JSON string).
     * Each favorite is a menu link the admin pinned: label + relative
     * admin href + the menu section it came from. Only relative admin
     * links are kept - no scheme, no protocol-relative URL, no
     * session/security tokens (they go stale and must never be
     * stored), no duplicates, capped so the flyout stays usable.
     */
    public static function cleanFavorites($v): array
    {
        if (is_string($v)) {
            // Zen Cart's admin strict sanitizer htmlspecialchars()es
            // every POST value, so the favorites JSON arrives with
            // &quot; instead of quotes and json_decode() would fail,
            // silently wiping the list. Decode first (the values are
            // re-validated field by field below).
            $v = json_decode(htmlspecialchars_decode($v, ENT_QUOTES), true);
        }
        $out = [];
        $seen = [];
        if (!is_array($v)) {
            return $out;
        }
        foreach ($v as $item) {
            if (!is_array($item)) continue;
            // Same strict-sanitizer encoding as above: a label with
            // & or quotes arrives as &amp;/&quot; - store the real
            // text, it is printed via textContent / hex-escaped JSON.
            $label = trim(preg_replace('/\s+/', ' ', htmlspecialchars_decode(self::str($item['label'] ?? ''), ENT_QUOTES)));
            $href = trim(htmlspecialchars_decode(self::str($item['href'] ?? ''), ENT_QUOTES));
            $section = trim(preg_replace('/\s+/', ' ', htmlspecialchars_decode(self::str($item['section'] ?? ''), ENT_QUOTES)));
            if ($label === '' || $href === '') continue;
            // Strip session / CSRF params wherever they sit.
            $href = preg_replace('/([?&])(zenAdminID|securityToken)=[^&]*/', '$1', $href);
            $href = preg_replace('/\?&/', '?', $href);
            $href = preg_replace('/&&+/', '&', $href);
            $href = rtrim($href, '?&');
            // Only a plain admin script link is pinnable:
            // "index.php?cmd=orders" (or another admin .php page).
            // Any scheme (http:, javascript:, data:, ...),
            // protocol-relative //host, absolute path, backslash or
            // parent-directory hop is refused, and the length is
            // capped so the stored JSON always fits its column.
            if (strlen($href) > 500) continue;
            if (!preg_match('#^[A-Za-z0-9_-]+\.php(?:\?[A-Za-z0-9_\-\.=&%\+,;:]*)?$#', $href)) continue;
            if (isset($seen[$href])) continue;
            $seen[$href] = true;
            // Character-safe truncation (v1.0.41): byte substr()
            // could cut a multibyte letter in half, json_encode()
            // then failed and an empty list overwrote the whole
            // favorites list. Scrub invalid UTF-8 and cut on
            // character boundaries instead.
            $out[] = ['label' => self::utf8Substr(self::utf8Scrub($label), 120),
                      'href' => $href,
                      'section' => self::utf8Substr(self::utf8Scrub($section), 60)];
            if (count($out) >= 50) break;
        }
        return $out;
    }

    /** Drop invalid UTF-8 sequences so json_encode() cannot fail on them. */
    private static function utf8Scrub(string $s): string
    {
        if (function_exists('mb_scrub')) {
            return mb_scrub($s, 'UTF-8');
        }
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s);
        return $clean === null ? '' : $clean;
    }

    /** First $chars characters (not bytes) of a UTF-8 string. */
    private static function utf8Substr(string $s, int $chars): string
    {
        if (function_exists('mb_substr')) {
            return mb_substr($s, 0, $chars, 'UTF-8');
        }
        if (preg_match_all('/./us', $s, $m)) {
            return implode('', array_slice($m[0], 0, $chars));
        }
        return substr($s, 0, $chars);
    }

    /**
     * JSON for a cleaned favorites list, or null when it cannot be
     * encoded / stored. Callers must NOT save on null: saving an
     * empty value over a good list is the v1.0.40 data-loss bug.
     * Unescaped unicode keeps long non-Latin labels inside the
     * TEXT column; if the list still does not fit, trailing items
     * are dropped rather than letting the column truncate the JSON.
     */
    private static function encodeFavorites(array $clean): ?string
    {
        while (true) {
            $json = json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json === false) {
                return null;
            }
            if (strlen($json) <= 60000 || $clean === []) {
                return $json;
            }
            array_pop($clean);
        }
    }

    /** This admin's own stored favorites (no global-row fallback). */
    private static function ownFavorites(int $adminId): array
    {
        global $db;
        if (!self::prefsTableExists()) return [];
        try {
            $q = $db->Execute("SELECT * FROM " . TABLE_ZENX_ADMIN_SKIN_PREFS .
                " WHERE admin_id = " . (int)$adminId);
            if (!$q->EOF) return self::cleanFavorites($q->fields['favorites'] ?? null);
        } catch (Throwable $e) {
        }
        return [];
    }

    /**
     * Save only the favorites for one admin, leaving every other
     * preference untouched. Creates the admin's row (defaults for
     * the rest) if they have never saved settings. Returns the
     * cleaned list actually stored, or null if the table is not
     * upgraded yet (run Plugin Manager > Upgrade).
     */
    public static function saveFavorites(int $adminId, $favorites): ?array
    {
        global $db;
        $clean = self::cleanFavorites($favorites);
        try {
            if (!self::prefsColumnsExist(['admin_id', 'favorites', 'date_modified'])) {
                return null;
            }
            $encoded = self::encodeFavorites($clean);
            if ($encoded === null) {
                return null;
            }
            $json = zen_db_input($encoded);
            $q = $db->Execute("SELECT admin_id FROM " . TABLE_ZENX_ADMIN_SKIN_PREFS .
                " WHERE admin_id = " . (int)$adminId);
            if ($q->EOF) {
                $db->Execute("INSERT INTO " . TABLE_ZENX_ADMIN_SKIN_PREFS .
                    " (admin_id, favorites, date_modified) VALUES (" .
                    (int)$adminId . ", '" . $json . "', NOW())");
            } else {
                $db->Execute("UPDATE " . TABLE_ZENX_ADMIN_SKIN_PREFS .
                    " SET favorites = '" . $json . "', date_modified = NOW()" .
                    " WHERE admin_id = " . (int)$adminId);
            }
        } catch (Throwable $e) {
            return null;
        }
        return $clean;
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
                'topbar_style' => isset(self::topbarStyles()[self::str($r['topbar_style'] ?? '')]) ? self::str($r['topbar_style']) : 'gradient',
                'heading_style' => isset(self::headingStyles()[self::str($r['heading_style'] ?? '')]) ? self::str($r['heading_style']) : 'theme',
                'heading_color' => preg_match('/^#[0-9a-fA-F]{6}$/', trim(self::str($r['heading_color'] ?? ''))) ? strtolower(trim(self::str($r['heading_color']))) : '',
                'favorites' => self::cleanFavorites($r['favorites'] ?? null)];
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

    /**
     * Save one admin's preferences. Returns false when the login
     * background stylesheet could not be written (folder not
     * writable), so the settings page can warn instead of the
     * failure staying silent.
     */
    public static function savePrefs(int $adminId, array $p): bool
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
                    'widgets', 'menu_position', 'login_background', 'topbar_style', 'heading_style', 'heading_color', 'favorites', 'date_modified'])) {
                throw new RuntimeException('zenX Admin prefs table missing or not upgraded');
            }
            $db->Execute("REPLACE INTO " . TABLE_ZENX_ADMIN_SKIN_PREFS .
                " (admin_id, enabled, preset, primary_color, accent_color, mode, cards, stock_widgets, panels, panel_style, widgets, menu_position, login_background, topbar_style, heading_style, heading_color, favorites, date_modified) VALUES (" .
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
                (isset(self::topbarStyles()[self::str($p['topbar_style'] ?? '')]) ? self::str($p['topbar_style']) : 'gradient') . "', '" .
                (isset(self::headingStyles()[self::str($p['heading_style'] ?? '')]) ? self::str($p['heading_style']) : 'theme') . "', '" .
                (preg_match('/^#[0-9a-fA-F]{6}$/', trim(self::str($p['heading_color'] ?? ''))) ? strtolower(trim(self::str($p['heading_color']))) : '') . "', '" .
                // Favorites ride along untouched unless the caller
                // submitted a new list (the settings Favorites tab).
                // An empty string is not a list - it means the tab
                // script never ran - so it keeps the stored list
                // instead of wiping it on a skin-only save. An
                // intentional clear-all submits '[]' / [].
                zen_db_input(self::encodeFavorites(array_key_exists('favorites', $p) && $p['favorites'] !== null
                    && !(is_string($p['favorites']) && trim($p['favorites']) === '')
                    ? self::cleanFavorites($p['favorites'])
                    : self::ownFavorites($adminId)) ?? self::encodeFavorites(self::ownFavorites($adminId)) ?? '[]') . "', NOW())");
            self::$lastSaveOk = true;
        } catch (Throwable $e) {
            self::$lastSaveOk = false;
            return true; // nothing else is changed when the save fails
        }
        return self::saveLoginBackground($p['login_background'] ?? 'splash');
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
    /** Returns false when the generated stylesheet could not be written. */
    public static function saveLoginBackground($choice): bool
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
        return self::writeLoginBackgroundCss($choice);
    }

    /**
     * Write the chosen login background stylesheet into THIS
     * version's css folder and remove the other choices' files.
     * Called on settings save AND by the installer on install /
     * upgrade (v1.0.41), so an upgrade - or the move from the old
     * JnsAdminSkin plugin - keeps the saved background instead of
     * reverting to the shipped Splash file. Returns false (and
     * logs) when a file cannot be written/removed; errors are
     * never hidden behind @.
     */
    public static function writeLoginBackgroundCss($choice): bool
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
        $ok = true;
        foreach (array_keys(self::loginBackgrounds()) as $key) {
            $file = $dir . '/global_stylesheet_zenx_login_' . $key . '.css';
            if ($key === $choice) {
                if (!is_dir($dir) || !is_writable($dir)
                    || file_put_contents($file, $rules[$key]) === false) {
                    error_log('zenX Admin: could not write login background stylesheet ' . $file
                        . ' - check the plugin css folder is writable by the web server.');
                    $ok = false;
                }
            } elseif (file_exists($file) && !unlink($file)) {
                error_log('zenX Admin: could not remove old login background stylesheet ' . $file);
                $ok = false;
            }
        }
        return $ok;
    }

    public static function cleanColor($c, string $fallback): string
    {
        $c = trim(self::str($c));
        return preg_match('/^#[0-9a-fA-F]{6}$/', $c) ? strtolower($c) : $fallback;
    }

    /**
     * Preset choices for the product-listing active-icon colour
     * (v1.0.33). The first entry is the default: follow the theme
     * accent (navy theme blue #2f80ed, the admin primary-button
     * blue). Any other hex can be picked with the colour picker.
     */
    public static function listingIconColorPresets(): array
    {
        return ['' => 'Theme accent (default)',
                '#2f80ed' => 'Theme blue', '#1b3a5c' => 'Navy',
                '#157347' => 'Green', '#14b8a6' => 'Teal',
                '#8e6fd8' => 'Purple', '#c0395e' => 'Burgundy',
                '#f39c12' => 'Amber', '#c0392b' => 'Red'];
    }

    /**
     * The shop's stored listing-icon colour: '' = follow the theme
     * accent, or a #rrggbb hex the shop picked. Shop-wide (the
     * configuration table, key ZENX_ADMIN_LISTING_ICON_COLOR, added
     * by the installer), unlike the per-login theme colours, so
     * every admin sees the same active-icon colour. Read from the
     * auto-loaded constant; anything malformed reads as ''.
     */
    public static function listingIconColorSetting(): string
    {
        if (!defined('ZENX_ADMIN_LISTING_ICON_COLOR')) {
            return '';
        }
        $v = trim(self::str(ZENX_ADMIN_LISTING_ICON_COLOR));
        return preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? strtolower($v) : '';
    }

    /**
     * Resolved active-icon colour for a page: the shop's picked
     * colour, or the signed-in admin's theme accent when the
     * setting is '' (the default).
     */
    public static function listingIconColor(string $accent): string
    {
        $setting = self::listingIconColorSetting();
        return $setting !== '' ? $setting : self::cleanColor($accent, '#2f80ed');
    }

    /**
     * Readable icon/text colour on a filled chip of $hex: white on
     * dark colours, near-black on light ones (relative luminance,
     * WCAG formula), so any picked colour stays readable in light
     * and dark mode.
     */
    private static function lum(string $hex): float
    {
        $lum = 0.0;
        foreach ([0.2126, 0.7152, 0.0722] as $i => $weight) {
            $c = hexdec(substr($hex, 1 + $i * 2, 2)) / 255;
            $lum += $weight * ($c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4));
        }
        return $lum;
    }

    private static function ratio(string $a, string $b): float
    {
        $x = self::lum($a);
        $y = self::lum($b);
        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }

    /** $a mixed toward $b; $t = 0..1 share of $b. */
    private static function mix(string $a, string $b, float $t): string
    {
        $out = '#';
        for ($i = 1; $i < 7; $i += 2) {
            $v = hexdec(substr($a, $i, 2)) * (1 - $t) + hexdec(substr($b, $i, 2)) * $t;
            $out .= str_pad(dechex((int)round($v)), 2, '0', STR_PAD_LEFT);
        }
        return $out;
    }

    /** $color moved toward $toward until it reads against every $against. */
    private static function readable(string $color, array $against, string $toward): string
    {
        for ($t = 0.0; $t <= 1.0; $t += 0.04) {
            $c = self::mix($color, $toward, $t);
            foreach ($against as $other) {
                if (self::ratio($c, $other) < 4.6) {
                    continue 2;
                }
            }
            return $c;
        }
        return $toward;
    }

    /**
     * CSS variables for heading bars, the header bar and links, each
     * adjusted to at least 4.5:1 (WCAG AA) whatever colour was picked.
     */
    public static function readableVars(string $primary, string $accent, string $heading): string
    {
        $text = self::ratio($heading, '#ffffff') >= 3.5 ? '#ffffff' : '#101318';
        $away = $text === '#ffffff' ? '#000000' : '#ffffff';
        $a = self::readable($heading, [$text], $away);
        $b = self::readable($accent, [$text], $away);
        $g = self::readable(self::mix($a, $text, 0.22), [$text], $away);
        $lightTint = self::mix('#f4f6f9', $heading, 0.18);
        $darkTint = self::mix('#1e242e', $heading, 0.18);
        $vars = [
            'bar-a' => $a,
            'bar-b' => $b,
            'bar-g' => $g,
            'bar-text' => $text,
            'primary' => self::readable($primary, ['#ffffff', '#eef3f9'], '#000000'),
            'ink' => self::readable($heading, ['#f4f6f9', $lightTint], '#000000'),
            'ink-dark' => self::readable($heading, ['#1e242e', $darkTint], '#ffffff'),
            'top-a' => self::readable($primary, ['#ffffff'], '#000000'),
            'top-b' => self::readable($accent, ['#ffffff'], '#000000'),
            'link' => self::readable($accent, ['#f4f6f9', '#e9eef5'], '#000000'),
        ];
        $css = '';
        foreach ($vars as $name => $value) {
            $css .= '--zenx-' . $name . ':' . $value . ';';
        }
        return $css;
    }

    public static function contrastText(string $hex): string
    {
        $hex = self::cleanColor($hex, '#2f80ed');
        $lum = 0.0;
        foreach ([0.2126, 0.7152, 0.0722] as $i => $weight) {
            $c = hexdec(substr($hex, 1 + $i * 2, 2)) / 255;
            $lum += $weight * ($c <= 0.03928 ? $c / 12.92
                : pow(($c + 0.055) / 1.055, 2.4));
        }
        return $lum > 0.35 ? '#14181f' : '#ffffff';
    }

    /**
     * Save the shop-wide listing-icon colour ('' = theme accent, or
     * #rrggbb). Updates the configuration row the installer added;
     * inserts it if an upgrade has not run yet, so saving from the
     * settings page always persists. Returns the value stored.
     */
    public static function saveListingIconColor($value): string
    {
        global $db;
        $v = trim(self::str($value));
        $v = preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? strtolower($v) : '';
        try {
            $table = defined('TABLE_CONFIGURATION') ? TABLE_CONFIGURATION
                : (defined('DB_PREFIX') ? DB_PREFIX : '') . 'configuration';
            $q = $db->Execute("SELECT configuration_id FROM " . $table .
                " WHERE configuration_key = 'ZENX_ADMIN_LISTING_ICON_COLOR'");
            if (!$q->EOF) {
                $db->Execute("UPDATE " . $table . " SET configuration_value = '" .
                    zen_db_input($v) . "', last_modified = NOW()" .
                    " WHERE configuration_key = 'ZENX_ADMIN_LISTING_ICON_COLOR'");
            } else {
                $g = $db->Execute("SELECT configuration_group_id FROM " . $table .
                    " WHERE configuration_key = 'STORE_NAME'");
                $groupId = !$g->EOF ? (int)$g->fields['configuration_group_id'] : 1;
                $db->Execute("INSERT INTO " . $table . " (configuration_title," .
                    " configuration_key, configuration_value, configuration_description," .
                    " configuration_group_id, sort_order, last_modified, date_added," .
                    " use_function, set_function) VALUES ('zenX Admin Listing Icon Color'," .
                    " 'ZENX_ADMIN_LISTING_ICON_COLOR', '" . zen_db_input($v) . "'," .
                    " 'Filled colour of active product-listing action icons (A, $, *, image)." .
                    " Empty = follow the theme accent. Set it in Tools > zenX Admin.', " .
                    $groupId . ", 0, NOW(), NOW(), NULL, NULL)");
            }
        } catch (Throwable $e) {
        }
        return $v;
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
                $q = $db->Execute("SELECT symbol_left, symbol_right FROM " . TABLE_CURRENCIES .
                    " WHERE code = '" . $code . "' LIMIT 1");
                if (!$q->EOF) {
                    // Zen Cart stores e.g. &euro; / &pound; - decode
                    // to the real character so escaping the value
                    // for output does not double-escape it into a
                    // literal "&euro;" on the dashboard (v1.0.41).
                    // A right-only symbol is used rather than
                    // falling back to a wrong '$'.
                    $left = trim(html_entity_decode(
                        (string)($q->fields['symbol_left'] ?? ''), ENT_QUOTES, 'UTF-8'));
                    $right = trim(html_entity_decode(
                        (string)($q->fields['symbol_right'] ?? ''), ENT_QUOTES, 'UTF-8'));
                    $picked = $left !== '' ? $left : $right;
                    $picked = trim(strip_tags($picked));
                    if ($picked !== '') {
                        $symbol = self::utf8Substr($picked, 8);
                    }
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
        $heading = isset(self::headingStyles()[self::str($prefs['heading_style'] ?? '')])
            ? self::str($prefs['heading_style']) : 'theme';
        $classes = ['zenx-admin-skin', 'zenx-menu-' . $menuPos, 'zenx-topbar-' . $topbar,
                    'zenx-heading-' . $heading];
        if (preg_match('/^#[0-9a-fA-F]{6}$/', trim(self::str($prefs['heading_color'] ?? '')))) {
            $classes[] = 'zenx-heading-custom';
        }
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

    /**
     * May the signed-in admin open the page named by a FILENAME_*
     * constant? Superusers may open everything; everyone else is
     * checked against their profile with check_page(), exactly as
     * Zen Cart's own dashboard widgets do. Fail closed: an unknown
     * page or a missing check_page() means no.
     */
    public static function canViewAdminPageConstant(string $const): bool
    {
        static $cache = [];
        if (array_key_exists($const, $cache)) {
            return $cache[$const];
        }
        $allowed = false;
        try {
            if (function_exists('zen_is_superuser') && zen_is_superuser()) {
                $allowed = true;
            } elseif (defined($const) && function_exists('check_page')) {
                $allowed = (bool)check_page((string)constant($const), '');
            }
        } catch (Throwable $e) {
            $allowed = false;
        }
        return $cache[$const] = $allowed;
    }

    /** May the signed-in admin open any of these FILENAME_* pages? */
    public static function canViewAnyAdminPageConstant(array $consts): bool
    {
        foreach ($consts as $const) {
            if (self::canViewAdminPageConstant($const)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Which dashboard data groups this admin's profile may see
     * (v1.0.41). Dashboard cards/panels must never show sales,
     * tax, customer or House Credit data to an admin whose profile
     * cannot open the matching page - and the queries for a group
     * are skipped entirely when the answer is no.
     */
    public static function dashboardPermissions(): array
    {
        // Zen Cart's own sales report page is
        // FILENAME_STATS_SALES_REPORT_GRAPHS (the name its
        // SalesReportDashboardWidget checks) - v1.0.41 checked only
        // FILENAME_STATS_SALES_REPORT, which stock Zen Cart does
        // not define, so non-superusers with the sales report in
        // their profile never saw the sales cards or tax panel.
        // The old name stays beside it: a separate sales-report
        // add-on may define it (v1.0.42).
        $salesReport = ['FILENAME_STATS_SALES_REPORT_GRAPHS',
                        'FILENAME_STATS_SALES_REPORT',
                        'FILENAME_ZENX_SALES_REPORT'];
        return [
            'orders' => self::canViewAdminPageConstant('FILENAME_ORDERS'),
            'sales' => self::canViewAnyAdminPageConstant($salesReport),
            'customers' => self::canViewAdminPageConstant('FILENAME_CUSTOMERS'),
            // The product list is FILENAME_CATEGORY_PRODUCT_LISTING
            // (Catalog > Categories/Products); FILENAME_CATEGORIES
            // is the single-category edit page. Both are accepted
            // here so no profile that saw the card loses it.
            'low_stock' => self::canViewAnyAdminPageConstant(
                ['FILENAME_STATS_PRODUCTS_LOWSTOCK',
                 'FILENAME_CATEGORY_PRODUCT_LISTING',
                 'FILENAME_CATEGORIES']),
            // Tax set-aside reads Zen Books transfers when that
            // plugin is installed, so it follows Zen Books access
            // then; without it, it is a sales-report figure.
            'tax' => defined('FILENAME_ZENX_CHECKS')
                ? self::canViewAdminPageConstant('FILENAME_ZENX_CHECKS')
                : self::canViewAnyAdminPageConstant(
                    ['FILENAME_STATS_SALES_REPORT_GRAPHS',
                     'FILENAME_STATS_SALES_REPORT']),
            'house_credit' => self::canViewAdminPageConstant('FILENAME_ZENX_HOUSE_CREDIT'),
        ];
    }

    /** Dashboard card data from existing store tables only. */
    public static function dashboardData(): array
    {
        global $db;
        // zenX dashboard replaces the stock KPI bars (hidden by CSS).
        $perm = self::dashboardPermissions();
        $d = ['orders_today' => 0, 'sales_today' => 0.0, 'customers_today' => 0,
              'orders_week' => 0, 'sales_week' => 0.0, 'low_stock' => 0, 'recent' => [],
              'permissions' => $perm];
        try {
            if ($perm['orders'] || $perm['sales']) {
                $q = $db->Execute("SELECT COUNT(*) c, COALESCE(SUM(order_total),0) s FROM " . TABLE_ORDERS .
                    " WHERE date_purchased >= CURDATE()");
                if ($perm['orders']) $d['orders_today'] = (int)$q->fields['c'];
                if ($perm['sales']) $d['sales_today'] = (float)$q->fields['s'];
                $q = $db->Execute("SELECT COUNT(*) c, COALESCE(SUM(order_total),0) s FROM " . TABLE_ORDERS .
                    " WHERE date_purchased >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
                if ($perm['orders']) $d['orders_week'] = (int)$q->fields['c'];
                if ($perm['sales']) $d['sales_week'] = (float)$q->fields['s'];
            }
            if ($perm['customers']) {
                $q = $db->Execute("SELECT COUNT(*) c FROM " . TABLE_CUSTOMERS_INFO .
                    " WHERE customers_info_date_account_created >= CURDATE()");
                $d['customers_today'] = (int)$q->fields['c'];
            }
            if ($perm['low_stock']) {
                $q = $db->Execute("SELECT COUNT(*) c FROM " . TABLE_PRODUCTS .
                    " WHERE products_status = 1 AND products_quantity BETWEEN 1 AND 5");
                $d['low_stock'] = (int)$q->fields['c'];
            }
            if ($perm['orders']) {
                $q = $db->Execute("SELECT orders_id, customers_name, order_total, date_purchased FROM " . TABLE_ORDERS .
                    " ORDER BY orders_id DESC LIMIT 5");
                while (!$q->EOF) { $d['recent'][] = $q->fields; $q->MoveNext(); }
            }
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
        $perm = self::dashboardPermissions();
        $p = ['tax' => null, 'house_credit' => null, 'low_stock' => [], 'recent_customers' => [],
              'permissions' => $perm];
        try {
            if (!$perm['tax']) {
                throw new RuntimeException('no tax panel permission');
            }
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
            if (!$perm['house_credit']) {
                throw new RuntimeException('no house credit panel permission');
            }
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
            if (!$perm['low_stock']) {
                throw new RuntimeException('no low stock panel permission');
            }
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
        } catch (Throwable $e) {
        }
        try {
            if (!$perm['customers']) {
                throw new RuntimeException('no recent customers panel permission');
            }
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
    // ---- Admin search + Help/Map (v1.0.49) -------------------------
    // Shop-wide settings live in the configuration table (same
    // precedent as the listing icon colour). Defaults are general:
    // search and map on, plain placeholder wording, no shop names.

    public static function searchSettingDefaults(): array
    {
        return [
            'ZENX_ADMIN_SEARCH_ENABLED' => '1',
            'ZENX_ADMIN_MAP_ENABLED' => '1',
            'ZENX_ADMIN_MAP_BUBBLE_ENABLED' => '0',
            'ZENX_ADMIN_MAP_BUBBLE_POSITION' => 'bottom-right',
            'ZENX_ADMIN_SEARCH_PLACEHOLDER' => 'Search admin pages & settings...',
            'ZENX_ADMIN_SEARCH_MAX_RESULTS' => '12',
            'ZENX_ADMIN_SEARCH_EXTRA_KEYWORDS' => '',
        ];
    }

    public static function searchSettings(): array
    {
        $out = self::searchSettingDefaults();
        foreach (array_keys($out) as $key) {
            if (defined($key)) {
                $out[$key] = (string)constant($key);
            }
        }
        $out['enabled'] = $out['ZENX_ADMIN_SEARCH_ENABLED'] !== '0';
        $out['map_enabled'] = $out['ZENX_ADMIN_MAP_ENABLED'] !== '0';
        $out['bubble_enabled'] = $out['ZENX_ADMIN_MAP_BUBBLE_ENABLED'] !== '0';
        $out['bubble_position'] = in_array($out['ZENX_ADMIN_MAP_BUBBLE_POSITION'], ['bottom-right', 'bottom-left'], true)
            ? $out['ZENX_ADMIN_MAP_BUBBLE_POSITION'] : 'bottom-right';
        $out['placeholder'] = trim($out['ZENX_ADMIN_SEARCH_PLACEHOLDER']) !== ''
            ? trim($out['ZENX_ADMIN_SEARCH_PLACEHOLDER'])
            : 'Search admin pages & settings...';
        $out['max_results'] = max(3, min(50, (int)$out['ZENX_ADMIN_SEARCH_MAX_RESULTS']));
        $out['extra_keywords'] = $out['ZENX_ADMIN_SEARCH_EXTRA_KEYWORDS'];
        return $out;
    }

    public static function saveSearchSettings(array $values): void
    {
        global $db;
        if (!isset($db)) {
            return;
        }
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $table = defined('TABLE_CONFIGURATION') ? TABLE_CONFIGURATION : $prefix . 'configuration';
        $titles = [
            'ZENX_ADMIN_SEARCH_ENABLED' => 'zenX Admin search box on',
            'ZENX_ADMIN_MAP_ENABLED' => 'zenX Admin Help/Map page on',
            'ZENX_ADMIN_MAP_BUBBLE_ENABLED' => 'zenX Admin Help/Map floating bubble on',
            'ZENX_ADMIN_MAP_BUBBLE_POSITION' => 'zenX Admin Help/Map bubble position',
            'ZENX_ADMIN_SEARCH_PLACEHOLDER' => 'zenX Admin search placeholder text',
            'ZENX_ADMIN_SEARCH_MAX_RESULTS' => 'zenX Admin search max results',
            'ZENX_ADMIN_SEARCH_EXTRA_KEYWORDS' => 'zenX Admin search extra keywords',
        ];
        foreach (self::searchSettingDefaults() as $key => $default) {
            if (!array_key_exists($key, $values)) {
                continue;
            }
            $value = (string)$values[$key];
            if ($key === 'ZENX_ADMIN_SEARCH_MAX_RESULTS') {
                $value = (string)max(3, min(50, (int)$value));
            }
            if (in_array($key, ['ZENX_ADMIN_SEARCH_ENABLED', 'ZENX_ADMIN_MAP_ENABLED', 'ZENX_ADMIN_MAP_BUBBLE_ENABLED'], true)) {
                $value = $value === '1' ? '1' : '0';
            }
            if ($key === 'ZENX_ADMIN_MAP_BUBBLE_POSITION') {
                $value = in_array($value, ['bottom-right', 'bottom-left'], true) ? $value : 'bottom-right';
            }
            $q = $db->Execute("SELECT configuration_id FROM " . $table .
                " WHERE configuration_key = '" . zen_db_input($key) . "'");
            if (!$q->EOF) {
                $db->Execute("UPDATE " . $table . " SET configuration_value = '" .
                    zen_db_input($value) . "', last_modified = now()" .
                    " WHERE configuration_key = '" . zen_db_input($key) . "'");
            } else {
                $g = $db->Execute("SELECT configuration_group_id FROM " . $table .
                    " WHERE configuration_key = 'STORE_NAME'");
                $groupId = !$g->EOF ? (int)$g->fields['configuration_group_id'] : 1;
                $db->Execute("INSERT INTO " . $table . " (configuration_title," .
                    " configuration_key, configuration_value, configuration_description," .
                    " configuration_group_id, sort_order, last_modified, date_added," .
                    " use_function, set_function) VALUES ('" . zen_db_input($titles[$key]) .
                    "', '" . zen_db_input($key) . "', '" . zen_db_input($value) .
                    "', 'Set in Tools > zenX Admin > Search & Map. Default: " .
                    zen_db_input($default === '' ? '(blank)' : $default) . "', " .
                    $groupId . ", 900, now(), now(), NULL, NULL)");
            }
        }
    }

    /** Plain-words synonyms for common pages/tabs (general wording). */
    public static function searchSynonyms(): array
    {
        return [
            'box' => 'boxes packaging carton parcel dimensions warehouse box manager',
            'expiry' => 'expire expired expiration use by shelf life batch alert banner snooze remind',
            'check' => 'cheque awaiting check payment banner snooze remind queue',
            'fraud' => 'held review risk flag banner snooze remind',
            'quote' => 'estimate quotation proposal',
            'sample' => 'samples swatch cart samples',
            'shipping' => 'ship freight parcel carrier rates zones',
            'price' => 'prices pricing cost markup sale special',
            'banner' => 'alert notice remind snooze dismiss',
            'order' => 'orders sales invoice packing slip',
            'customer' => 'customers account accounts',
            'product' => 'products catalog item items stock inventory',
            'category' => 'categories catalog',
            'tax' => 'taxes vat sales tax',
            'payment' => 'payments gateway checkout',
            'email' => 'mail newsletter message',
            'report' => 'reports statistics stats',
            'store rules' => 'rules policies free shipping threshold wording',
            'house cleaning' => 'data retention archive purge cleanup old quotes returns fraud cart expiry sample check drafts logs db_cache delete old records',
            'retention' => 'house cleaning archive purge cleanup old records',
        ];
    }

    /**
     * Curated tab/setting destinations that are not menu items.
     * Each entry is only offered when its page is registered AND the
     * signed-in admin may open that page, so other shops simply do
     * not see entries for plugins they do not have.
     */
    public static function curatedSearchEntries(): array
    {
        return [
            ['label' => 'Box Manager', 'cmd' => 'zenx_elite_shipper', 'params' => 'screen=boxes',
             'where' => 'Modules > zenX Elite Shipper > Box Manager tab',
             'keywords' => 'box boxes packaging carton parcel dimensions warehouse'],
            ['label' => 'Elite Shipper Insurance', 'cmd' => 'zenx_elite_shipper', 'params' => 'screen=insurance',
             'where' => 'Modules > zenX Elite Shipper > Insurance',
             'keywords' => 'shipping insurance carrier parcel freight'],
            ['label' => 'Expiry Tracker banner settings', 'cmd' => 'zenx_adhesive_expiry', 'params' => '',
             'where' => 'Catalog > zenX Expiry Tracker > Banner settings',
             'keywords' => 'expiry expire expired alert banner snooze remind days'],
            ['label' => 'Check Generator banner settings', 'cmd' => 'zenx_remote_check', 'params' => 'tab=settings',
             'where' => 'Tools > zenX Check Generator > Settings',
             'keywords' => 'check cheque awaiting banner snooze remind days settings'],
            ['label' => 'Check Generator queue', 'cmd' => 'zenx_remote_check', 'params' => 'tab=queue',
             'where' => 'Tools > zenX Check Generator > Queue',
             'keywords' => 'check cheque awaiting queue'],
            ['label' => 'Fraud Guard banner / rules', 'cmd' => 'zenx_fraud_guard', 'params' => 'tab=rules',
             'where' => 'Tools > zenX Fraud Guard > Rules',
             'keywords' => 'fraud held review banner snooze remind rules settings'],
            ['label' => 'Cart samples', 'cmd' => 'zenx_sample_orders', 'params' => 'tab=cart',
             'where' => 'Customers > zenX Sample Orders > Cart samples',
             'keywords' => 'sample samples cart swatch rates weight size'],
            ['label' => 'Sample Orders settings', 'cmd' => 'zenx_sample_orders', 'params' => 'tab=settings',
             'where' => 'Customers > zenX Sample Orders > Settings',
             'keywords' => 'sample samples settings price shipping'],
            ['label' => 'Store Rules', 'cmd' => 'zenx_template_settings', 'params' => 'tab=store-rules',
             'where' => 'Tools > zenX Template Settings > Store Rules',
             'keywords' => 'store rules policies free shipping threshold wording banner'],
            ['label' => 'Template banner settings', 'cmd' => 'zenx_template_settings', 'params' => 'tab=banner',
             'where' => 'Tools > zenX Template Settings > Banner',
             'keywords' => 'banner header announcement'],
            ['label' => 'Admin search & map settings', 'cmd' => 'zenx_admin_skin', 'params' => '',
             'where' => 'Tools > zenX Admin > Search & Map',
             'keywords' => 'admin search map help where settings banner'],
            ['label' => 'Admin Help / Map', 'cmd' => 'zenx_admin_help', 'params' => '',
             'where' => 'Tools > zenX Admin Help / Map',
             'keywords' => 'help map where is everything guide'],
            // Separate plugin; only offered when its page is registered
            // and the signed-in admin may open it (see adminSearchIndex).
            ['label' => 'zenX House Cleaning', 'cmd' => 'zenx_house_cleaning', 'params' => '',
             'where' => 'Tools > zenX House Cleaning',
             'keywords' => 'house cleaning data retention archive purge cleanup old quotes returns fraud cart abandonment expiry sample orders check drafts logs db_cache delete old records'],
        ];
    }

    /**
     * Permission-filtered index of registered admin pages plus the
     * curated tab/setting destinations above. A page the signed-in
     * admin cannot open never appears (superusers see all).
     */
    public static function adminSearchIndex(): array
    {
        global $db;
        $entries = [];
        $allowedCmds = [];
        if (!isset($db)) {
            return $entries;
        }
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $table = defined('TABLE_ADMIN_PAGES') ? TABLE_ADMIN_PAGES : $prefix . 'admin_pages';
        $menus = [
            'access' => 'Access', 'catalog' => 'Catalog',
            'configuration' => 'Configuration', 'customers' => 'Customers',
            'extras' => 'Extras', 'gv' => 'Gift Vouchers',
            'localization' => 'Localization', 'modules' => 'Modules',
            'reports' => 'Reports', 'taxes' => 'Taxes', 'tools' => 'Tools',
        ];
        try {
            $rows = $db->Execute("SELECT page_key, language_key, main_page, page_params," .
                " menu_key, display_on_menu FROM " . $table .
                " ORDER BY menu_key, sort_order, page_key");
        } catch (Throwable $e) {
            return $entries;
        }
        $super = function_exists('zen_is_superuser') && zen_is_superuser();
        while (!$rows->EOF) {
            $f = $rows->fields;
            $rows->MoveNext();
            $mainPage = (string)($f['main_page'] ?? '');
            if ($mainPage === '' || !defined($mainPage)) {
                continue;
            }
            $cmd = preg_replace('/\.php$/', '', (string)constant($mainPage));
            if ($cmd === '' || !preg_match('/^[A-Za-z0-9_\-]+$/', $cmd)) {
                continue;
            }
            if (!$super) {
                if (!function_exists('check_page') || !check_page((string)constant($mainPage), '')) {
                    continue;
                }
            }
            $allowedCmds[$cmd] = true;
            $langKey = (string)($f['language_key'] ?? '');
            $label = ($langKey !== '' && defined($langKey))
                ? (string)constant($langKey)
                : trim(preg_replace('/\s+/', ' ', str_replace('_', ' ', $cmd)));
            $menu = $menus[(string)($f['menu_key'] ?? '')] ?? ucfirst((string)($f['menu_key'] ?? 'Admin'));
            $params = trim((string)($f['page_params'] ?? ''));
            $keywords = strtolower($label . ' ' . str_replace('_', ' ', $cmd) . ' ' . $menu);
            foreach (self::searchSynonyms() as $word => $extra) {
                if (strpos($keywords, $word) !== false) {
                    $keywords .= ' ' . $extra;
                }
            }
            $entries[] = [
                'label' => $label,
                'where' => $menu . ' > ' . $label . (($f['display_on_menu'] ?? 'Y') === 'N' ? ' (tab / hidden page)' : ''),
                'url' => 'index.php?cmd=' . $cmd . ($params !== '' ? '&' . $params : ''),
                'keywords' => $keywords,
            ];
        }
        foreach (self::curatedSearchEntries() as $c) {
            if (empty($allowedCmds[$c['cmd']])) {
                continue;
            }
            $entries[] = [
                'label' => $c['label'],
                'where' => $c['where'],
                'url' => 'index.php?cmd=' . $c['cmd'] . ($c['params'] !== '' ? '&' . $c['params'] : ''),
                'keywords' => strtolower($c['label'] . ' ' . $c['where'] . ' ' . $c['keywords']),
            ];
        }
        // Shop's own extra keywords: one per line,
        //   plain words = cmd&tab=settings | Label shown
        $settings = self::searchSettings();
        foreach (preg_split('/\r\n|\r|\n/', (string)$settings['extra_keywords']) as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '=') === false) {
                continue;
            }
            [$words, $rest] = array_map('trim', explode('=', $line, 2));
            $label = $words;
            if (strpos($rest, '|') !== false) {
                [$rest, $label] = array_map('trim', explode('|', $rest, 2));
            }
            $cmd = preg_replace('/[^A-Za-z0-9_\-].*$/', '', $rest);
            if ($words === '' || $cmd === '' || empty($allowedCmds[$cmd])) {
                continue;
            }
            $entries[] = [
                'label' => $label !== '' ? $label : $words,
                'where' => 'Custom keyword',
                'url' => 'index.php?cmd=' . $rest,
                'keywords' => strtolower($words . ' ' . $label),
            ];
        }
        // Dedupe identical label+url, keep first.
        $seen = [];
        $out = [];
        foreach ($entries as $e) {
            $k = strtolower($e['label']) . '|' . $e['url'];
            if (isset($seen[$k])) {
                continue;
            }
            $seen[$k] = true;
            $out[] = $e;
        }
        return $out;
    }

}

// Legacy class-name alias so companion plugins/templates that
// still reference the pre-rename name keep working.
if (!class_exists('JnsAdminSkinManager', false)) {
    class_alias('ZenxAdminSkinManager', 'JnsAdminSkinManager');
}
