<?php
if (!defined('IS_ADMIN_FLAG') && !is_file('includes/application_top.php')) { die('Illegal Access'); }
/**
 * zenX Admin favorites endpoint: pin/unpin admin menu links for the
 * signed-in admin only. POST + security token, JSON in/out.
 *   action=toggle  label, href, section  -> add or remove one link
 *   action=save    favorites (JSON list) -> replace the whole list
 * Registered hidden (not on any menu); granted to every admin
 * profile by the installer so each login can keep its own list.
 * @license GNU General Public License v2.0
 */
require 'includes/application_top.php';
require_once __DIR__ . '/includes/classes/ZenxAdminSkinManager.php';

$zenxFavOut = static function (array $payload, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
};

$adminId = (int)($_SESSION['admin_id'] ?? 0);
if ($adminId <= 0) {
    $zenxFavOut(['ok' => false, 'error' => 'not signed in'], 403);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $zenxFavOut(['ok' => false, 'error' => 'POST only'], 405);
}
$zenxTokenOk = isset($_SESSION['securityToken'], $_POST['securityToken'])
    && is_string($_POST['securityToken'])
    && hash_equals((string)$_SESSION['securityToken'], $_POST['securityToken']);
if (!$zenxTokenOk) {
    $zenxFavOut(['ok' => false, 'error' => 'security token missing or invalid'], 403);
}

$action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
$current = ZenxAdminSkinManager::getPrefs($adminId)['favorites'] ?? [];

if ($action === 'toggle') {
    $item = ZenxAdminSkinManager::cleanFavorites([[
        'label' => is_string($_POST['label'] ?? null) ? $_POST['label'] : '',
        'href' => is_string($_POST['href'] ?? null) ? $_POST['href'] : '',
        'section' => is_string($_POST['section'] ?? null) ? $_POST['section'] : '',
    ]]);
    if ($item === []) {
        $zenxFavOut(['ok' => false, 'error' => 'not a pinnable admin link'], 422);
    }
    $item = $item[0];
    $next = [];
    $removed = false;
    foreach ($current as $fav) {
        if ($fav['href'] === $item['href']) {
            $removed = true;
            continue;
        }
        $next[] = $fav;
    }
    if (!$removed) {
        $next[] = $item;
    }
    $saved = ZenxAdminSkinManager::saveFavorites($adminId, $next);
    if ($saved === null) {
        $zenxFavOut(['ok' => false, 'error' => 'favorites storage not ready - open Tools > zenX Admin and press Repair settings table'], 500);
    }
    $zenxFavOut(['ok' => true, 'favorites' => $saved, 'pinned' => !$removed]);
}

if ($action === 'save') {
    $list = is_string($_POST['favorites'] ?? null) ? $_POST['favorites'] : '[]';
    $saved = ZenxAdminSkinManager::saveFavorites($adminId, $list);
    if ($saved === null) {
        $zenxFavOut(['ok' => false, 'error' => 'favorites storage not ready - open Tools > zenX Admin and press Repair settings table'], 500);
    }
    $zenxFavOut(['ok' => true, 'favorites' => $saved]);
}

$zenxFavOut(['ok' => false, 'error' => 'unknown action'], 400);
