<?php
if (!defined('IS_ADMIN_FLAG') && !is_file('includes/application_top.php')) { die('Illegal Access'); }
/**
 * zenX House Cleaning - data retention settings.
 * Tools > zenX House Cleaning. Per module: archive after days,
 * purge after days, purge on/off (default OFF), export before
 * purge on/off, with defaults beside the fields and a read-only
 * dry-run count of what would archive/purge today.
 * @license GNU General Public License v2.0
 */
require 'includes/application_top.php';
require_once __DIR__ . '/includes/classes/ZenxHouseCleaning.php';

$zenxHcTokenOk = isset($_SESSION['securityToken'], $_POST['securityToken'])
    && is_string($_POST['securityToken'])
    && hash_equals((string)$_SESSION['securityToken'], $_POST['securityToken']);
$zenxHcActor = 'admin#' . (int)($_SESSION['admin_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['zenx_hc_save'])) {
    if (!$zenxHcTokenOk) {
        $messageStack->add_session('House Cleaning settings were NOT saved: the form security token was missing or invalid. Please reload the page and try again.', 'error');
        zen_redirect(zen_href_link(FILENAME_ZENX_HOUSE_CLEANING));
    }
    $values = ['master_enabled' => !empty($_POST['master_enabled']), 'modules' => [], 'review_per_page' => (int)($_POST['review_per_page'] ?? 25), 'review_valid_days' => (int)($_POST['review_valid_days'] ?? 30), 'require_review' => !empty($_POST['require_review'])];
    foreach (array_keys(ZenxHouseCleaning::modules()) as $key) {
        $posted = is_array($_POST['mod'][$key] ?? null) ? $_POST['mod'][$key] : [];
        $values['modules'][$key] = [
            'archive_days' => is_scalar($posted['archive_days'] ?? null) ? (int)$posted['archive_days'] : 0,
            'purge_days' => is_scalar($posted['purge_days'] ?? null) ? (int)$posted['purge_days'] : 0,
            'purge_enabled' => !empty($posted['purge_enabled']),
            'export_before_purge' => !empty($posted['export_before_purge']),
        ];
    }
    ZenxHouseCleaning::ensureSchema();
    ZenxHouseCleaning::saveSettings($values);
    ZenxHouseCleaning::audit($zenxHcActor, 'ALL', 'settings', 0, '', 'Retention settings saved. Master ' . ($values['master_enabled'] ? 'ON' : 'OFF') . '.');
    $messageStack->add_session('zenX House Cleaning settings saved. Nothing was archived or deleted by saving.', 'success');
    zen_redirect(zen_href_link(FILENAME_ZENX_HOUSE_CLEANING));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['zenx_hc_run_confirm'])) {
    if (!$zenxHcTokenOk) {
        $messageStack->add_session('House Cleaning run was NOT started: the form security token was missing or invalid.', 'error');
        zen_redirect(zen_href_link(FILENAME_ZENX_HOUSE_CLEANING));
    }
    if (empty($_POST['zenx_hc_reviewed_confirm'])) {
        $messageStack->add_session('Run was NOT started: tick the review confirmation first. Purge only deletes records confirmed on Review records.', 'error');
        zen_redirect(zen_href_link(FILENAME_ZENX_HOUSE_CLEANING));
    }
    ZenxHouseCleaning::ensureSchema();
    $summary = ZenxHouseCleaning::run($zenxHcActor);
    if (empty($summary['master_enabled'])) {
        $messageStack->add_session('House Cleaning master switch is OFF, so the run archived and purged nothing. Turn it on and save first if you want the scheduled runner to work.', 'warning');
    } else {
        $archived = 0;
        $purged = 0;
        foreach ($summary['modules'] as $r) {
            $archived += (int)$r['archived'];
            $purged += (int)$r['purged'];
        }
        $messageStack->add_session('House Cleaning run finished: ' . $archived . ' archived, ' . $purged . ' purged (purge only happens for modules whose purge switch is on). See the audit log below.', 'success');
    }
    zen_redirect(zen_href_link(FILENAME_ZENX_HOUSE_CLEANING));
}

// --- Review records: exact archive/purge lists, CSV, exclude/include, confirm ---
$zenxHcReviewKey = isset($_GET['review']) && is_string($_GET['review']) && isset(ZenxHouseCleaning::modules()[$_GET['review']]) ? $_GET['review'] : '';
$zenxHcReviewKind = (($_GET['kind'] ?? '') === 'purge') ? 'purge' : 'archive';
if ($zenxHcReviewKey !== '' && isset($_GET['export'])) {
    $all = ZenxHouseCleaning::reviewRecords($zenxHcReviewKey, $zenxHcReviewKind, is_string($_GET['q'] ?? null) ? $_GET['q'] : '', 1, 5000);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="house-cleaning-review-' . strtolower($zenxHcReviewKey) . '-' . $zenxHcReviewKind . '-' . date('Ymd-His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['module','kind','record_key','reference','date','status','customer','amount','detail','excluded','reviewed_confirmed']);
    foreach ($all['rows'] as $r) {
        fputcsv($out, [$zenxHcReviewKey, $zenxHcReviewKind, $r['record_key'], $r['reference'], $r['date'], $r['status'], $r['customer'], $r['amount'], $r['detail'], $r['excluded'] ? 'yes' : 'no', $r['reviewed'] ? 'yes' : 'no']);
    }
    fclose($out);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['zenx_hc_review_action'])) {
    if (!$zenxHcTokenOk) {
        $messageStack->add_session('Review action was NOT applied: security token missing or invalid. Reload and try again.', 'error');
        zen_redirect(zen_href_link(FILENAME_ZENX_HOUSE_CLEANING));
    }
    $rk = is_string($_POST['review_module'] ?? null) && isset(ZenxHouseCleaning::modules()[$_POST['review_module']]) ? $_POST['review_module'] : '';
    $kind = (($_POST['review_kind'] ?? '') === 'purge') ? 'purge' : 'archive';
    $checked = is_array($_POST['record_key'] ?? null) ? array_values(array_filter($_POST['record_key'], 'is_scalar')) : [];
    $allKeys = is_array($_POST['all_record_key'] ?? null) ? array_values(array_filter($_POST['all_record_key'], 'is_scalar')) : [];
    ZenxHouseCleaning::ensureSchema();
    if ($rk !== '' && $_POST['zenx_hc_review_action'] === 'save_selection') {
        // Unchecked on this page = exclude/keep; checked = include.
        $unchecked = array_values(array_diff(array_map('strval', $allKeys), array_map('strval', $checked)));
        ZenxHouseCleaning::setExcluded($rk, $kind, $unchecked, true, $zenxHcActor);
        ZenxHouseCleaning::setExcluded($rk, $kind, $checked, false, $zenxHcActor);
        $messageStack->add_session('Review selection saved: ' . count($checked) . ' included, ' . count($unchecked) . ' excluded (kept) on this page. Nothing was deleted.', 'success');
    } elseif ($rk !== '' && $_POST['zenx_hc_review_action'] === 'confirm_purge') {
        $unchecked = array_values(array_diff(array_map('strval', $allKeys), array_map('strval', $checked)));
        ZenxHouseCleaning::setExcluded($rk, 'purge', $unchecked, true, $zenxHcActor);
        ZenxHouseCleaning::setExcluded($rk, 'purge', $checked, false, $zenxHcActor);
        $n = ZenxHouseCleaning::confirmReviewed($rk, $checked, $zenxHcActor);
        $messageStack->add_session('Reviewed and confirmed ' . $n . ' purge record(s) for ' . ZenxHouseCleaning::modules()[$rk]['label']
            . '. Only confirmed records can purge, and only when the master + module purge switches are on. Nothing was deleted yet.', 'success');
        $kind = 'purge';
    }
    zen_redirect(zen_href_link(FILENAME_ZENX_HOUSE_CLEANING, 'review=' . $rk . '&kind=' . $kind
        . (is_string($_POST['q'] ?? null) && $_POST['q'] !== '' ? '&q=' . urlencode($_POST['q']) : '')
        . (isset($_POST['page']) ? '&page=' . max(1, (int)$_POST['page']) : '')));
}

$zenxHcSettings = ZenxHouseCleaning::settings();
$zenxHcDry = ZenxHouseCleaning::dryRun();
$zenxHcAudit = ZenxHouseCleaning::recentAudit(25);
$zenxHcSchemaOk = ZenxHouseCleaning::schemaOk();
$zenxHcEsc = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
<style>
.zenx-hc{max-width:1400px;padding:18px 22px 60px;color:#1c2733}
.zenx-hc h1{color:var(--zenx-primary,#1b3a5c);font-weight:700;margin-top:0}
body.zenx-admin-skin.zenx-dark .zenx-hc{color:#e2e8f0}
body.zenx-admin-skin.zenx-dark .zenx-hc h1{color:#fff}
.zenx-hc .zhc-sub{opacity:.85;max-width:980px}
.zenx-hc .zhc-card{border:1px solid #dbe3ec;border-radius:12px;margin:16px 0;background:#fff;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.06)}
body.zenx-admin-skin.zenx-dark .zenx-hc .zhc-card{background:#1e242e;border-color:#39434f}
.zenx-hc .zhc-card h2{margin:0;padding:14px 18px;font-size:18px;background:#eef4fb}
body.zenx-admin-skin.zenx-dark .zenx-hc .zhc-card h2{background:#27313f}
.zenx-hc .zhc-body{padding:14px 18px}
.zenx-hc table{width:100%;border-collapse:collapse}
.zenx-hc th,.zenx-hc td{padding:9px 10px;border-top:1px solid #e6edf4;vertical-align:top;text-align:left}
body.zenx-admin-skin.zenx-dark .zenx-hc th,body.zenx-admin-skin.zenx-dark .zenx-hc td{border-top-color:#333c48}
.zenx-hc input[type=number]{width:90px;padding:6px 8px}
.zenx-hc .zhc-default{opacity:.7;font-size:12px;display:block;margin-top:2px}
.zenx-hc .zhc-note{opacity:.75;font-size:13px;max-width:340px}
.zenx-hc .zhc-never li{margin:3px 0}
.zenx-hc .zhc-count{font-weight:700;white-space:nowrap}
.zenx-hc label.zhc-switch{font-weight:400;white-space:nowrap;cursor:pointer}
.zenx-hc .btn{min-height:36px;border-radius:999px}
@media(max-width:900px){.zenx-hc{padding:14px 10px 60px}.zenx-hc table{display:block;overflow-x:auto}}
</style>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid zenx-hc">
  <h1>zenX House Cleaning</h1>
  <p class="zhc-sub"><strong>Data retention:</strong> how long old records stay in each module's
     working list before they are archived, and when they may be purged (deleted) for good.
     <strong>Purging is off everywhere by default</strong> and stays off until you turn on both the
     master switch and a module's own purge switch. Saving this page never deletes anything.
     The counts below are a dry run - what <em>would</em> archive or purge today.</p>

  <?php if (!$zenxHcSchemaOk) { ?>
    <div class="alert alert-warning">The House Cleaning audit/archive tables are not created yet.
      They are created by the plugin installer on install/upgrade, or the first time you save or run below.</div>
  <?php } ?>

  <?php if ($zenxHcReviewKey !== '') {
      $zenxHcQ = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
      $zenxHcPage = max(1, (int)($_GET['page'] ?? 1));
      $zenxHcReview = ZenxHouseCleaning::reviewRecords($zenxHcReviewKey, $zenxHcReviewKind, $zenxHcQ, $zenxHcPage, $zenxHcSettings['review_per_page']);
      $zenxHcLabel = ZenxHouseCleaning::modules()[$zenxHcReviewKey]['label'];
  ?>
  <section class="zhc-card" id="zhc-review">
    <h2>Review records - <?php echo $zenxHcEsc($zenxHcLabel); ?></h2>
    <div class="zhc-body">
      <p>Exact records that would <?php echo $zenxHcReviewKind; ?> today
         (older than <?php echo (int)$zenxHcReview['days']; ?> days by this module's setting).
         <strong>Nothing is deleted here.</strong> Uncheck a record to exclude/keep it.
         <?php if ($zenxHcReviewKind === 'purge') { ?>Purge only deletes records you
         <strong>Confirm reviewed</strong> here - unreviewed records are skipped.<?php } ?></p>
      <p>
        <a class="btn <?php echo $zenxHcReviewKind === 'archive' ? 'btn-primary' : 'btn-default'; ?>"
           href="<?php echo zen_href_link(FILENAME_ZENX_HOUSE_CLEANING, 'review=' . $zenxHcReviewKey . '&kind=archive'); ?>">Would archive</a>
        <a class="btn <?php echo $zenxHcReviewKind === 'purge' ? 'btn-primary' : 'btn-default'; ?>"
           href="<?php echo zen_href_link(FILENAME_ZENX_HOUSE_CLEANING, 'review=' . $zenxHcReviewKey . '&kind=purge'); ?>">Would purge</a>
        <a class="btn btn-default" href="<?php echo zen_href_link(FILENAME_ZENX_HOUSE_CLEANING, 'review=' . $zenxHcReviewKey . '&kind=' . $zenxHcReviewKind . '&export=1' . ($zenxHcQ !== '' ? '&q=' . urlencode($zenxHcQ) : '')); ?>">Export CSV</a>
        <a class="btn btn-default" href="<?php echo zen_href_link(FILENAME_ZENX_HOUSE_CLEANING); ?>">Close review</a>
      </p>
      <?php echo zen_draw_form('zenx_hc_review_search', FILENAME_ZENX_HOUSE_CLEANING, '', 'get'); ?>
        <input type="hidden" name="cmd" value="<?php echo $zenxHcEsc(FILENAME_ZENX_HOUSE_CLEANING); ?>">
        <input type="hidden" name="review" value="<?php echo $zenxHcEsc($zenxHcReviewKey); ?>">
        <input type="hidden" name="kind" value="<?php echo $zenxHcEsc($zenxHcReviewKind); ?>">
        <label>Search <input type="text" name="q" value="<?php echo $zenxHcEsc($zenxHcQ); ?>" placeholder="reference, customer, status..."></label>
        <button type="submit" class="btn btn-default">Search</button>
        <span class="zhc-default">Showing <?php echo count($zenxHcReview['rows']); ?> of <?php echo (int)$zenxHcReview['total']; ?> matching
          (<?php echo (int)$zenxHcReview['eligible_total']; ?> eligible) - page <?php echo (int)$zenxHcReview['page']; ?> of <?php echo (int)$zenxHcReview['pages']; ?>,
          <?php echo (int)$zenxHcReview['per_page']; ?> per page (setting below, default 25)</span>
      </form>
      <?php echo zen_draw_form('zenx_hc_review', FILENAME_ZENX_HOUSE_CLEANING, '', 'post'); ?>
        <input type="hidden" name="review_module" value="<?php echo $zenxHcEsc($zenxHcReviewKey); ?>">
        <input type="hidden" name="review_kind" value="<?php echo $zenxHcEsc($zenxHcReviewKind); ?>">
        <input type="hidden" name="q" value="<?php echo $zenxHcEsc($zenxHcQ); ?>">
        <input type="hidden" name="page" value="<?php echo (int)$zenxHcReview['page']; ?>">
      <table>
        <thead><tr><th>Include</th><th>Reference</th><th>Date</th><th>Status</th><th>Customer</th><th>Amount</th><th>Detail</th><th>State</th></tr></thead>
        <tbody>
        <?php if ($zenxHcReview['rows'] === []) { ?>
          <tr><td colspan="8">No records would <?php echo $zenxHcReviewKind; ?> today<?php echo $zenxHcQ !== '' ? ' matching that search' : ''; ?>.</td></tr>
        <?php } ?>
        <?php foreach ($zenxHcReview['rows'] as $r) { ?>
          <tr>
            <td><input type="hidden" name="all_record_key[]" value="<?php echo $zenxHcEsc($r['record_key']); ?>">
                <input type="checkbox" name="record_key[]" value="<?php echo $zenxHcEsc($r['record_key']); ?>" <?php echo $r['excluded'] ? '' : 'checked'; ?>></td>
            <td><?php echo $zenxHcEsc($r['reference'] !== '' ? $r['reference'] : $r['record_key']); ?></td>
            <td><?php echo $zenxHcEsc($r['date']); ?></td>
            <td><?php echo $zenxHcEsc($r['status']); ?></td>
            <td><?php echo $zenxHcEsc($r['customer']); ?></td>
            <td><?php echo $zenxHcEsc($r['amount']); ?></td>
            <td class="zhc-note"><?php echo $zenxHcEsc($r['detail']); ?></td>
            <td><?php echo $r['excluded'] ? 'Excluded (kept)' : ($r['reviewed'] ? 'Reviewed/confirmed' : 'Not reviewed'); ?></td>
          </tr>
        <?php } ?>
        </tbody>
      </table>
      <p style="margin-top:12px">
        <button type="submit" name="zenx_hc_review_action" value="save_selection" class="btn btn-default">Save include/exclude</button>
        <?php if ($zenxHcReviewKind === 'purge') { ?>
        <button type="submit" name="zenx_hc_review_action" value="confirm_purge" class="btn btn-primary"
          onclick="return confirm('Confirm you reviewed the checked records on this page? Only confirmed records can purge. Nothing is deleted by confirming.');">
          Confirm reviewed purge records (this page)</button>
        <?php } ?>
      </p>
      </form>
      <p>
        <?php for ($i = 1; $i <= $zenxHcReview['pages']; $i++) { ?>
          <?php if ($i === $zenxHcReview['page']) { ?><strong><?php echo $i; ?></strong>
          <?php } else { ?><a href="<?php echo zen_href_link(FILENAME_ZENX_HOUSE_CLEANING, 'review=' . $zenxHcReviewKey . '&kind=' . $zenxHcReviewKind . '&page=' . $i . ($zenxHcQ !== '' ? '&q=' . urlencode($zenxHcQ) : '')); ?>"><?php echo $i; ?></a><?php } ?>
        <?php } ?>
      </p>
    </div>
  </section>
  <?php } ?>

  <section class="zhc-card">
    <h2>Never purged</h2>
    <div class="zhc-body">
      <p>These are kept. House Cleaning never deletes them, whatever the switches say
         (archive/hide only, in their own modules):</p>
      <ul class="zhc-never">
        <?php foreach (ZenxHouseCleaning::neverPurgeList() as $item) { ?>
          <li><?php echo $zenxHcEsc($item); ?></li>
        <?php } ?>
      </ul>
      <p class="zhc-note">Tax and financial records should be kept 7+ years. When in doubt,
         archive out of the working list instead of purging.</p>
    </div>
  </section>

  <?php echo zen_draw_form('zenx_house_cleaning', FILENAME_ZENX_HOUSE_CLEANING, '', 'post'); ?>
  <section class="zhc-card">
    <h2>Retention settings</h2>
    <div class="zhc-body">
      <p><label class="zhc-switch"><input type="checkbox" name="master_enabled" value="1"
        <?php echo $zenxHcSettings['master_enabled'] ? 'checked' : ''; ?>>
        <strong>Master switch:</strong> scheduled runner may archive (and purge, where a module's
        purge switch is also on)</label>
        <span class="zhc-default">Default: off. With this off, the runner archives and purges nothing.</span></p>
      <p><label class="zhc-switch"><input type="checkbox" name="require_review" value="1"
        <?php echo $zenxHcSettings['require_review'] ? 'checked' : ''; ?>>
        <strong>Require review before purge:</strong> purge only deletes exact records confirmed on Review records</label>
        <span class="zhc-default">Default: on. Turn off only if you accept purging unreviewed records.</span></p>
      <p><label>Review records per page <input type="number" min="5" max="200" name="review_per_page" value="<?php echo (int)$zenxHcSettings['review_per_page']; ?>"></label>
        <span class="zhc-default">Default: 25</span>
        <label>Reviewed purge confirmation valid (days) <input type="number" min="1" max="365" name="review_valid_days" value="<?php echo (int)$zenxHcSettings['review_valid_days']; ?>"></label>
        <span class="zhc-default">Default: 30. After that, review and confirm again before purge.</span></p>
      <table>
        <thead><tr>
          <th>Module</th><th>Archive after (days)</th><th>Purge after (days)</th>
          <th>Purge enabled</th><th>Export before purge</th>
          <th>Dry run today</th><th>What counts</th>
        </tr></thead>
        <tbody>
        <?php foreach (ZenxHouseCleaning::modules() as $key => $def) {
            $s = $zenxHcSettings['modules'][$key];
            $d = $zenxHcDry[$key];
        ?>
          <tr>
            <td><strong><?php echo $zenxHcEsc($def['label']); ?></strong>
              <?php if (!$d['installed']) { ?><span class="zhc-default"><?php echo $zenxHcEsc($d['reason'] !== '' ? $d['reason'] : 'not installed on this store'); ?> - row disabled, nothing is queried for it</span><?php } ?>
              <?php if ($d['installed']) { ?><span class="zhc-default"><?php echo (int)$d['total']; ?> records now<?php echo $d['already_archived'] ? ', ' . (int)$d['already_archived'] . ' already archived' : ''; ?></span><?php } ?>
            </td>
            <td><input type="number" min="0" max="36500" name="mod[<?php echo $key; ?>][archive_days]" value="<?php echo (int)$s['archive_days']; ?>"<?php echo $d['installed'] ? '' : ' disabled'; ?>>
              <span class="zhc-default">Default: <?php echo (int)$def['archive']; ?></span></td>
            <td><input type="number" min="0" max="36500" name="mod[<?php echo $key; ?>][purge_days]" value="<?php echo (int)$s['purge_days']; ?>"<?php echo $d['installed'] ? '' : ' disabled'; ?>>
              <span class="zhc-default">Default: <?php echo (int)$def['purge']; ?></span></td>
            <td><label class="zhc-switch"><input type="checkbox" name="mod[<?php echo $key; ?>][purge_enabled]" value="1" <?php echo $s['purge_enabled'] ? 'checked' : ''; ?><?php echo $d['installed'] ? '' : ' disabled'; ?>> On</label>
              <span class="zhc-default">Default: off (destructive)</span></td>
            <td><label class="zhc-switch"><input type="checkbox" name="mod[<?php echo $key; ?>][export_before_purge]" value="1" <?php echo $s['export_before_purge'] ? 'checked' : ''; ?><?php echo $d['installed'] ? '' : ' disabled'; ?>> On</label>
              <span class="zhc-default">Default: on</span></td>
            <td class="zhc-count"><?php echo $d['installed']
                ? (int)$d['archive'] . ' would archive<br>' . (int)$d['purge'] . ' would purge'
                : '-'; ?>
              <?php if ($d['installed']) { ?><br><a class="btn btn-default" href="<?php echo zen_href_link(FILENAME_ZENX_HOUSE_CLEANING, 'review=' . $key . '&kind=purge'); ?>">Review records</a><?php } ?>
            </td>
            <td class="zhc-note"><?php echo $zenxHcEsc($def['note']); ?></td>
          </tr>
        <?php } ?>
        </tbody>
      </table>
      <p style="margin-top:14px">
        <button type="submit" name="zenx_hc_save" value="1" class="btn btn-primary">Save settings</button>
        <a class="btn btn-default" href="#zhc-run-confirm">Run now...</a>
      </p>
      <p class="zhc-note">Scheduled runs: point a cron job at
        <code>cron/zenx_house_cleaning_cron.php</code> in this plugin folder (see README).
        A run archives/purges at most <?php echo ZenxHouseCleaning::BATCH_LIMIT; ?> records per module,
        exports before purging where set, and writes an audit entry for every action.
        If an export fails, that module's purge is skipped.</p>
    </div>
  </section>
  </form>


  <section class="zhc-card" id="zhc-run-confirm">
    <h2>Run House Cleaning - confirm first</h2>
    <div class="zhc-body">
      <?php $zenxHcTotA = 0; $zenxHcTotP = 0; foreach ($zenxHcDry as $d) { $zenxHcTotA += (int)$d['archive']; $zenxHcTotP += (int)$d['purge']; } ?>
      <p>Dry run today: <strong><?php echo $zenxHcTotA; ?> would archive, <?php echo $zenxHcTotP; ?> would purge</strong>
         across all modules. Archive/purge only happens where switches are on
         (master <?php echo $zenxHcSettings['master_enabled'] ? 'ON' : 'OFF'; ?>).
         Purge deletes <strong>only records confirmed on Review records</strong>
         <?php echo $zenxHcSettings['require_review'] ? '' : '(require-review is OFF in settings)'; ?>,
         excluded records are kept, export first where set.</p>
      <?php echo zen_draw_form('zenx_house_cleaning_run', FILENAME_ZENX_HOUSE_CLEANING, '', 'post'); ?>
        <p><label class="zhc-switch"><input type="checkbox" name="zenx_hc_reviewed_confirm" value="1">
          I reviewed the records (Review records buttons above) and confirm this run</label></p>
        <button type="submit" name="zenx_hc_run_confirm" value="1" class="btn btn-primary">Confirm and run</button>
      </form>
    </div>
  </section>
  <section class="zhc-card">
    <h2>Audit log</h2>
    <div class="zhc-body">
      <?php if ($zenxHcAudit === []) { ?>
        <p>No House Cleaning actions yet. Settings saves, runs, archives, purges and skips will be listed here.</p>
      <?php } else { ?>
      <table>
        <thead><tr><th>When</th><th>Who</th><th>Module</th><th>Action</th><th>Records</th><th>Export</th><th>Detail</th></tr></thead>
        <tbody>
        <?php foreach ($zenxHcAudit as $row) { ?>
          <tr>
            <td><?php echo $zenxHcEsc($row['run_at']); ?></td>
            <td><?php echo $zenxHcEsc($row['actor']); ?></td>
            <td><?php echo $zenxHcEsc($row['module']); ?></td>
            <td><?php echo $zenxHcEsc($row['action']); ?></td>
            <td><?php echo (int)$row['record_count']; ?></td>
            <td><?php echo $zenxHcEsc($row['export_file']); ?></td>
            <td class="zhc-note"><?php echo $zenxHcEsc($row['detail']); ?></td>
          </tr>
        <?php } ?>
        </tbody>
      </table>
      <?php } ?>
    </div>
  </section>
</div>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
