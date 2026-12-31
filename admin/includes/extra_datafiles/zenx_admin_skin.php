<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** zenX Admin: filenames + tables (admin). */
if (!defined('FILENAME_ZENX_ADMIN_SKIN')) define('FILENAME_ZENX_ADMIN_SKIN', 'zenx_admin_skin');
if (!defined('FILENAME_ZENX_ADMIN_FAVORITES')) define('FILENAME_ZENX_ADMIN_FAVORITES', 'zenx_admin_favorites');
if (!defined('FILENAME_ZENX_ADMIN_HELP')) define('FILENAME_ZENX_ADMIN_HELP', 'zenx_admin_help');
if (!defined('FILENAME_ZENX_HOUSE_CLEANING')) define('FILENAME_ZENX_HOUSE_CLEANING', 'zenx_house_cleaning');
if (!defined('TABLE_ZENX_ADMIN_SKIN_PREFS')) define('TABLE_ZENX_ADMIN_SKIN_PREFS', DB_PREFIX . 'zenx_admin_skin_prefs');
// Legacy constant alias (pre-rename name) for companion plugins/templates.
if (!defined('FILENAME_JNS_ADMIN_SKIN')) define('FILENAME_JNS_ADMIN_SKIN', 'zenx_admin_skin');
