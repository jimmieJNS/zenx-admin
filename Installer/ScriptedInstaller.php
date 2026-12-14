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
     */
    private function zenxLoadManager(): void
    {
        if (!defined('IS_ADMIN_FLAG')) define('IS_ADMIN_FLAG', true);
        if (!defined('TABLE_JNS_ADMIN_SKIN_PREFS') && defined('DB_PREFIX')) {
            define('TABLE_JNS_ADMIN_SKIN_PREFS', DB_PREFIX . 'jns_admin_skin_prefs');
        }
        require_once dirname(__DIR__) . '/admin/includes/classes/JnsAdminSkinManager.php';
    }

    /** Register the settings page for every admin profile. */
    private function zenxRegisterAdminPage(): void
    {
        global $db;
        zen_deregister_admin_pages(['toolsJnsAdminSkin']);
        zen_register_admin_page('toolsJnsAdminSkin', 'BOX_TOOLS_JNS_ADMIN_SKIN',
            'FILENAME_JNS_ADMIN_SKIN', '', 'tools', 'Y', 23);
        // Every admin profile may set their own colors.
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES . " (profile_id, page_key)
            SELECT profile_id, 'toolsJnsAdminSkin' FROM " . TABLE_ADMIN_PROFILES);
    }

    protected function executeInstall()
    {
        $this->zenxLoadManager();
        // Idempotent: CREATE TABLE IF NOT EXISTS + add any missing
        // columns. Existing preference rows are preserved, so a
        // reinstall after uninstall picks up everyone's saved colors.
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
        // registration and profile permissions are left as
        // install (or the shop owner) set them.
        JnsAdminSkinManager::ensureSchema();
        parent::executeUpgrade($oldVersion);
    }

    protected function executeUninstall()
    {
        // Non-destructive: only deregister the settings page. The
        // preferences table (every admin's saved colors/mode) and the
        // generated login-background stylesheet are deliberately kept,
        // so reinstalling restores everyone's settings. Uninstalling
        // does remove the skin and the Zen Books header pill. To purge
        // everything instead, follow the Uninstall / purge steps in
        // README.md (drop the prefs table, delete the generated
        // global_stylesheet_zenx_login_*.css, remove the plugin folder).
        zen_deregister_admin_pages(['toolsJnsAdminSkin']);
        parent::executeUninstall();
    }
}
