<?php
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

/**
 * zenX Admin installer.
 * @license GNU General Public License v2.0
 */
class ScriptedInstaller extends ScriptedInstallBase
{
    /**
     * Load the preferences manager for schema work. Schema is created /
     * migrated ONLY here (install + upgrade) - never at runtime on
     * ordinary admin page loads.
     *
     * The table constant is defined here if needed: the plugin's
     * extra_datafiles file (which normally defines it) is loaded by
     * Zen Cart only for installed plugins, so during a fresh install
     * the constant does not exist yet.
     */
    private function zenxLoadManager(): void
    {
        if (!defined('IS_ADMIN_FLAG')) define('IS_ADMIN_FLAG', true);
        if (!defined('TABLE_ZENX_ADMIN_SKIN_PREFS') && defined('DB_PREFIX')) {
            define('TABLE_ZENX_ADMIN_SKIN_PREFS', DB_PREFIX . 'zenx_admin_skin_prefs');
        }
        require_once dirname(__DIR__) . '/admin/includes/classes/ZenxAdminSkinManager.php';
    }

    /** Preferences table name, without relying on the constant. */
    private function zenxPrefsTable(): string
    {
        if (defined('TABLE_ZENX_ADMIN_SKIN_PREFS')) {
            return TABLE_ZENX_ADMIN_SKIN_PREFS;
        }
        return (defined('DB_PREFIX') ? DB_PREFIX : '') . 'zenx_admin_skin_prefs';
    }

    /**
     * Grant the settings page to the Superuser profile only. This
     * page can change the store-wide login background, so other
     * profiles are not granted automatically; a superuser can grant
     * them in Admin > Tools > Admin Profiles if every admin should
     * set their own colors.
     */
    private function zenxGrantSuperuser(): void
    {
        global $db;
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES . " (profile_id, page_key)
            SELECT profile_id, 'toolsZenxAdminSkin' FROM " . TABLE_ADMIN_PROFILES . "
            WHERE profile_id = 1 OR profile_name = 'Superuser'");
    }

    /** Register the settings page (Superuser profile only). */
    private function zenxRegisterAdminPage(): void
    {
        zen_deregister_admin_pages(['toolsZenxAdminSkin']);
        zen_register_admin_page('toolsZenxAdminSkin', 'BOX_TOOLS_ZENX_ADMIN_SKIN',
            'FILENAME_ZENX_ADMIN_SKIN', '', 'tools', 'Y', 23);
        $this->zenxGrantSuperuser();
    }


    /** Rename legacy (pre-zenx_) tables to zenx_ names, preserving data.
     *  Runs on install/upgrade before schema creation. If both legacy and
     *  zenx_ tables exist, nothing is renamed or dropped. */
    private function zenxRenameLegacyTables(): void
    {
        global $db;
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        $map = ['jns_admin_skin_prefs' => 'zenx_admin_skin_prefs'];
        $exists = function (string $t) use ($db): bool {
            $r = $db->Execute("SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='" . zen_db_input($t) . "'");
            return (int)$r->fields['c'] > 0;
        };
        foreach ($map as $legacy => $new) {
            foreach (array_unique([$prefix . $legacy, $legacy]) as $from) {
                $to = $prefix . $new;
                if ($from !== $to && $exists($from) && !$exists($to) && !$exists($new)) {
                    $db->Execute("RENAME TABLE `" . $from . "` TO `" . $to . "`");
                    break;
                }
            }
        }
    }

    /**
     * v1.0.3 rename migration. Releases up to v1.0.2 shipped under
     * the legacy plugin folder/identity named in $legacy below;
     * v1.0.3 ships as ZenxAdminSkin with zenx_* names throughout.
     * Configuration keys and zenx_ tables did not change, so all
     * merchant settings and data carry over untouched. This moves
     * the legacy plugin registration history and admin-profile
     * access to the new names, removes the legacy registration and
     * admin page, and rewrites stored set_function/use_function
     * references that named legacy helpers. The legacy strings in
     * this one method are kept solely to find and migrate them.
     * After installing v1.0.3 the old plugin folder can be
     * deleted.
     */
    private function migrateRenamedPlugin(): void
    {
        global $db;
        $legacy = [
            'unique_key' => 'JnsAdminSkin',
            'page_keys' => ['toolsJnsAdminSkin' => 'toolsZenxAdminSkin'],
            'stored_refs' => ['jns_admin_skin' => 'zenx_admin_skin', 'JnsAdminSkin' => 'ZenxAdminSkin'],
        ];
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        $tableExists = static function (string $table) use ($db): bool {
            $check = $db->Execute("SHOW TABLES LIKE '" . str_replace('_', '\\_', $table) . "'");
            return !$check->EOF;
        };
        $versionsTable = $prefix . 'plugin_control_versions';
        if ($tableExists($versionsTable)) {
            $db->Execute("UPDATE `" . $versionsTable . "` SET unique_key = 'ZenxAdminSkin'"
                . " WHERE unique_key = '" . zen_db_input($legacy['unique_key']) . "'");
        }
        $pluginTable = defined('TABLE_PLUGIN_CONTROL')
            ? TABLE_PLUGIN_CONTROL
            : $prefix . 'plugin_control';
        if ($tableExists($pluginTable)) {
            $db->Execute("DELETE FROM `" . $pluginTable . "` WHERE unique_key = '"
                . zen_db_input($legacy['unique_key']) . "'");
        }
        $profilesTable = defined('TABLE_ADMIN_PAGES_TO_PROFILES')
            ? TABLE_ADMIN_PAGES_TO_PROFILES
            : $prefix . 'admin_pages_to_profiles';
        if ($tableExists($profilesTable)) {
            foreach ($legacy['page_keys'] as $oldKey => $newKey) {
                $db->Execute("INSERT IGNORE INTO `" . $profilesTable . "` (profile_id, page_key)"
                    . " SELECT profile_id, '" . zen_db_input($newKey) . "' FROM `" . $profilesTable . "`"
                    . " WHERE page_key = '" . zen_db_input($oldKey) . "'");
                $db->Execute("DELETE FROM `" . $profilesTable . "` WHERE page_key = '"
                    . zen_db_input($oldKey) . "'");
            }
        }
        if (function_exists('zen_deregister_admin_pages')) {
            zen_deregister_admin_pages(array_keys($legacy['page_keys']));
        }
        $configTable = defined('TABLE_CONFIGURATION')
            ? TABLE_CONFIGURATION
            : $prefix . 'configuration';
        if ($tableExists($configTable) && !empty($legacy['stored_refs'])) {
            $where = [];
            foreach (array_keys($legacy['stored_refs']) as $oldRef) {
                $where[] = "INSTR(set_function, '" . zen_db_input($oldRef) . "') > 0";
                $where[] = "INSTR(use_function, '" . zen_db_input($oldRef) . "') > 0";
            }
            $rows = $db->Execute("SELECT configuration_id, set_function, use_function FROM `"
                . $configTable . "` WHERE " . implode(' OR ', $where));
            while (!$rows->EOF) {
                $setFunction = str_replace(array_keys($legacy['stored_refs']),
                    array_values($legacy['stored_refs']), (string)($rows->fields['set_function'] ?? ''));
                $useFunction = str_replace(array_keys($legacy['stored_refs']),
                    array_values($legacy['stored_refs']), (string)($rows->fields['use_function'] ?? ''));
                $db->Execute("UPDATE `" . $configTable . "` SET set_function = '"
                    . zen_db_input($setFunction) . "', use_function = '"
                    . zen_db_input($useFunction) . "' WHERE configuration_id = "
                    . (int)$rows->fields['configuration_id']);
                $rows->MoveNext();
            }
        }
    }

    protected function executeInstall()
    {
        $this->migrateRenamedPlugin();
        $this->zenxRenameLegacyTables();
        $this->zenxLoadManager();
        // Idempotent: CREATE TABLE IF NOT EXISTS + add any missing
        // columns. Existing preference rows (e.g. from an earlier
        // version that kept them) are preserved.
        ZenxAdminSkinManager::ensureSchema();
        $this->zenxRegisterAdminPage();
        parent::executeInstall();
    }

    protected function executeUpgrade($oldVersion = null)
    {
        $this->migrateRenamedPlugin();
        $this->zenxRenameLegacyTables();
        $this->zenxLoadManager();
        // Same idempotent schema step as install: creates the table if
        // it is missing and adds any columns this version needs,
        // without touching existing preference rows. The settings-page
        // registration and existing profile permissions are left as
        // install (or the shop owner) set them; the Superuser grant
        // is re-asserted so a superuser can always reach the page.
        ZenxAdminSkinManager::ensureSchema();
        $this->zenxRegisterAdminPage();
        parent::executeUpgrade($oldVersion);
    }

    protected function executeUninstall()
    {
        global $db;
        // Clean uninstall: remove everything this plugin added.
        // 1. Profile grants for the settings page (core's
        //    zen_deregister_admin_pages() removes only the
        //    admin_pages row, not the grants).
        $db->Execute("DELETE FROM " . TABLE_ADMIN_PAGES_TO_PROFILES . "
            WHERE page_key = 'toolsZenxAdminSkin'");
        // 2. The settings page registration.
        zen_deregister_admin_pages(['toolsZenxAdminSkin']);
        // 3. The preferences table - every admin's saved theme,
        //    colors and mode are deleted with it.
        $db->Execute("DROP TABLE IF EXISTS " . $this->zenxPrefsTable());
        // 4. The generated login-background stylesheet(s) in the
        //    plugin folder. The shipped splash placeholder is
        //    restored to its as-shipped content (saving the splash
        //    choice overwrites it); the other choices' generated
        //    files are deleted.
        $cssDir = dirname(__DIR__) . '/admin/includes/css';
        foreach (['gradient', 'plain', 'dark'] as $key) {
            $file = $cssDir . '/global_stylesheet_zenx_login_' . $key . '.css';
            if (file_exists($file)) {
                @unlink($file);
            }
        }
        @file_put_contents(
            $cssDir . '/global_stylesheet_zenx_login_splash.css',
            "/* zenX Admin login background: splash (default rules live in the main stylesheet) */\n"
        );
        parent::executeUninstall();
    }
}
