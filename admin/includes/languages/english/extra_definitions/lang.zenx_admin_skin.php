<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
$define = ['BOX_TOOLS_ZENX_ADMIN_SKIN' => 'zenX Admin', 'BOX_TOOLS_ZENX_ADMIN_FAVORITES' => 'zenX Admin Favorites', 'BOX_TOOLS_ZENX_ADMIN_HELP' => 'zenX Admin Help / Map', 'BOX_TOOLS_ZENX_HOUSE_CLEANING' => 'zenX House Cleaning'];
$define['BOX_TOOLS_JNS_ADMIN_SKIN'] = 'zenX Admin'; // legacy language-key alias
return $define;
