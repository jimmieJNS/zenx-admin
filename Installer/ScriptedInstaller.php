<?php
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

/**
 * zenX Admin installer.
 * @license GNU General Public License v2.0
 */
class ScriptedInstaller extends ScriptedInstallBase
{
    protected function executeInstall()
    {
        global $db;
        if (!defined('IS_ADMIN_FLAG')) define('IS_ADMIN_FLAG', true);
        require_once dirname(__DIR__) . '/admin/includes/classes/JnsAdminSkinManager.php';
        JnsAdminSkinManager::ensureSchema();
        zen_deregister_admin_pages(['toolsJnsAdminSkin']);
        zen_register_admin_page('toolsJnsAdminSkin', 'BOX_TOOLS_JNS_ADMIN_SKIN',
            'FILENAME_JNS_ADMIN_SKIN', '', 'tools', 'Y', 23);
        // Every admin profile may set their own colors.
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES . " (profile_id, page_key)
            SELECT profile_id, 'toolsJnsAdminSkin' FROM " . TABLE_ADMIN_PROFILES);
        parent::executeInstall();
    }

    protected function executeUninstall()
    {
        // Keep saved color preferences on uninstall.
        zen_deregister_admin_pages(['toolsJnsAdminSkin']);
        parent::executeUninstall();
    }
}
