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
        if (!defined('TABLE_JNS_ADMIN_SKIN_PREFS') && defined('DB_PREFIX')) {
            define('TABLE_JNS_ADMIN_SKIN_PREFS', DB_PREFIX . 'jns_admin_skin_prefs');
        }
        require_once dirname(__DIR__) . '/admin/includes/classes/JnsAdminSkinManager.php';
    }

    /** Preferences table name, without relying on the constant. */
    private function zenxPrefsTable(): string
    {
        if (defined('TABLE_JNS_ADMIN_SKIN_PREFS')) {
            return TABLE_JNS_ADMIN_SKIN_PREFS;
        }
        return (defined('DB_PREFIX') ? DB_PREFIX : '') . 'jns_admin_skin_prefs';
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
            SELECT profile_id, 'toolsJnsAdminSkin' FROM " . TABLE_ADMIN_PROFILES . "
            WHERE profile_id = 1 OR profile_name = 'Superuser'");
    }

    /** Register the settings page (Superuser profile only). */
    private function zenxRegisterAdminPage(): void
    {
        zen_deregister_admin_pages(['toolsJnsAdminSkin']);
        zen_register_admin_page('toolsJnsAdminSkin', 'BOX_TOOLS_JNS_ADMIN_SKIN',
            'FILENAME_JNS_ADMIN_SKIN', '', 'tools', 'Y', 23);
        $this->zenxGrantSuperuser();
    }

    protected function executeInstall()
    {
        $this->zenxLoadManager();
        // Idempotent: CREATE TABLE IF NOT EXISTS + add any missing
        // columns. Existing preference rows (e.g. from an earlier
        // version that kept them) are preserved.
        JnsAdminSkinManager::ensureSchema();
        $this->zenxRegisterAdminPage();
        parent::executeInstall();
    }

    protected function executeUpgrade($oldVersion = null)
    {
        $this->zenxLoadManager();
        // Same idempotent schema step as install: creates the table if
        // it is missing and adds any columns this version needs,
        // without touching existing preference rows. The settings-page
        // registration and existing profile permissions are left as
        // install (or the shop owner) set them; the Superuser grant
        // is re-asserted so a superuser can always reach the page.
        JnsAdminSkinManager::ensureSchema();
        $this->zenxGrantSuperuser();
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
            WHERE page_key = 'toolsJnsAdminSkin'");
        // 2. The settings page registration.
        zen_deregister_admin_pages(['toolsJnsAdminSkin']);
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
