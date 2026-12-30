<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/**
 * zenX Admin cross-tab activity sync.
 *
 * Zen Cart's admin inactivity timer (jTimeout, loaded by
 * keepalive_module.php) only watches mouse movement in its own tab,
 * so an idle admin tab could log the whole session out while staff
 * were actively working in another tab (e.g. the POS register,
 * whose heartbeat kept the server session alive but never reset
 * the other tabs' timers).
 *
 * This script shares one "last activity" timestamp across every
 * admin tab on this site (localStorage storage events, plus
 * BroadcastChannel where available). Clicks, keys, touches,
 * scrolling and mouse movement in any tab — and the POS register
 * heartbeat, via window.zenxAdminActivity() — reset every tab's
 * inactivity timer and, at most once a minute, ping keepalive.php
 * so the server session matches. If ALL tabs sit idle, nothing
 * here fires and the normal SESSION_TIMEOUT_ADMIN logout happens
 * exactly as before. The timeout length itself is not changed.
 *
 * Runs for every signed-in admin whether or not the skin is
 * enabled for them. Degrades silently if localStorage or
 * BroadcastChannel is unavailable (single-tab behaviour).
 *
 * Diagnostic: add ?zenx_activity_test=1 to any admin URL to show
 * a small badge with the last shared-activity time.
 *
 * @license GNU General Public License v2.0
 */
if (!defined('IS_ADMIN_FLAG') || empty($_SESSION['admin_id'])) {
    return;
}
$zenxActivityScope = (defined('DIR_WS_ADMIN') ? DIR_WS_ADMIN : '/admin/');
$zenxActivityTimeout = defined('SESSION_TIMEOUT_ADMIN') ? (int)SESSION_TIMEOUT_ADMIN : 900;
if ($zenxActivityTimeout < 30) {
    $zenxActivityTimeout = 900;
}
?>
<script id="zenx-admin-activity-sync">
(function () {
  'use strict';
  if (window.zenxAdminActivity) { return; }

  var scope = location.hostname + <?php echo json_encode($zenxActivityScope, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
  var activityKey = 'zenx-admin-activity:' + scope;
  var timeoutMs = <?php echo (int)$zenxActivityTimeout; ?> * 1000;
  var lastSeen = 0;
  var lastWrite = 0;
  var lastPing = Date.now();
  var channel = null;

  try {
    if ('BroadcastChannel' in window) {
      channel = new BroadcastChannel(activityKey);
      channel.onmessage = function (e) { receive(e && e.data); };
    }
  } catch (err) { channel = null; }

  function resetLocalTimer() {
    try {
      if (window.jTimeout && typeof window.jTimeout.resetExpiration === 'function') {
        window.jTimeout.resetExpiration();
        if (typeof window.jTimeout.stopFlashing === 'function') {
          window.jTimeout.stopFlashing();
        }
      }
    } catch (err) { /* timer not up yet; next activity/storage event retries */ }
    try {
      if (window.jQuery) {
        var alertBox = window.jQuery('#jTimeoutAlert');
        if (alertBox.length && typeof alertBox.closeAlert === 'function') {
          alertBox.closeAlert();
        }
      }
    } catch (err) { /* no warning showing */ }
    updateBadge();
  }

  function pingServer() {
    var now = Date.now();
    if (now - lastPing < 60000) { return; }
    lastPing = now;
    try {
      fetch('keepalive.php', { credentials: 'same-origin', cache: 'no-store' })
        .catch(function () { /* next activity retries */ });
    } catch (err) { /* older browser: page loads still extend the session */ }
  }

  function markActivity(opts) {
    opts = opts || {};
    var now = Date.now();
    lastSeen = now;
    resetLocalTimer();
    if (opts.ping !== false) { pingServer(); }
    if (!opts.force && now - lastWrite < 4000) { return now; }
    lastWrite = now;
    try { window.localStorage.setItem(activityKey, String(now)); } catch (err) { /* private mode etc. */ }
    try { if (channel) { channel.postMessage(now); } } catch (err) { /* ignore */ }
    return now;
  }

  function receive(ts) {
    ts = parseInt(ts, 10);
    if (!ts || ts <= lastSeen) { return; }
    lastSeen = ts;
    resetLocalTimer();
  }

  window.zenxAdminActivity = markActivity;
  window.zenxAdminActivityKey = activityKey;
  window.zenxAdminActivityLast = function () { return lastSeen; };

  window.addEventListener('storage', function (e) {
    if (e && e.key === activityKey) { receive(e.newValue); }
  });

  ['pointerdown', 'keydown', 'touchstart', 'wheel', 'scroll', 'mousemove'].forEach(function (type) {
    window.addEventListener(type, function () { markActivity(); }, { passive: true, capture: true });
  });

  document.addEventListener('visibilitychange', function () {
    if (document.hidden) { return; }
    try { receive(window.localStorage.getItem(activityKey)); } catch (err) { /* ignore */ }
  });

  // If another tab was active recently, adopt that timestamp once
  // jTimeout exists (it is initialised after this script loads).
  try {
    var stored = parseInt(window.localStorage.getItem(activityKey), 10);
    if (stored && Date.now() - stored < timeoutMs) {
      lastSeen = stored;
      var tries = 0;
      var adopt = window.setInterval(function () {
        tries++;
        if (window.jTimeout || tries > 40) {
          window.clearInterval(adopt);
          if (window.jTimeout) { resetLocalTimer(); }
        }
      }, 250);
    }
  } catch (err) { /* localStorage unavailable: single-tab behaviour */ }

  // Optional diagnostic badge: ?zenx_activity_test=1
  var badge = null;
  function updateBadge() {
    if (!badge) { return; }
    badge.textContent = 'zenX activity sync: last activity ' +
      (lastSeen ? new Date(lastSeen).toLocaleTimeString() : '—');
  }
  try {
    if (/[?&]zenx_activity_test=1\b/.test(location.search)) {
      var showBadge = function () {
        badge = document.createElement('div');
        badge.id = 'zenx-activity-test-badge';
        badge.style.cssText = 'position:fixed;right:10px;bottom:10px;z-index:2147483646;' +
          'background:#1b3a5c;color:#fff;padding:8px 12px;border-radius:8px;' +
          'font:13px/1.4 system-ui,sans-serif;box-shadow:0 2px 10px rgba(0,0,0,.35)';
        document.body.appendChild(badge);
        updateBadge();
      };
      if (document.body) { showBadge(); }
      else { document.addEventListener('DOMContentLoaded', showBadge); }
    }
  } catch (err) { /* badge is diagnostic only */ }
})();
</script>
<?php
unset($zenxActivityScope, $zenxActivityTimeout);
