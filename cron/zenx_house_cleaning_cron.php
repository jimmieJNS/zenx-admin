<?php
/**
 * zenX House Cleaning CLI runner (data retention).
 *
 *   php zenx_house_cleaning_cron.php           # dry run: counts only, changes nothing
 *   php zenx_house_cleaning_cron.php --run     # archive/purge per Tools > zenX House Cleaning
 *
 * Gates for any real run: the House Cleaning master switch must be
 * on, and purging additionally needs each module's own purge
 * switch on (both default OFF). Export-before-purge and the audit
 * log apply exactly as on the settings page. Schedule --run daily,
 * for example:
 *   20 3 * * * www-data /usr/bin/php /path/to/zc_plugins/ZenxAdminSkin/v1.0.53/cron/zenx_house_cleaning_cron.php --run >> /path/to/private/house-cleaning.log 2>&1
 *
 * @license GNU General Public License v2.0
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}
$pluginDir = dirname(__DIR__);
$webRoot = dirname(__DIR__, 4) . '/';
require $webRoot . 'includes/configure.php';
if (!defined('IS_ADMIN_FLAG')) {
    define('IS_ADMIN_FLAG', true);
}
if (!function_exists('zen_db_input')) {
    function zen_db_input($value)
    {
        return str_replace(['\\', "'", '"', "\0"], ['\\\\', "\\'", '\\"', '\\0'], (string)$value);
    }
}

/** Minimal $db shim (Execute/fields/EOF/MoveNext) over PDO for CLI. */
class ZenxHouseCleaningCliDb
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = new PDO(
            'mysql:host=' . DB_SERVER . ';dbname=' . DB_DATABASE . ';charset=utf8mb4',
            DB_SERVER_USERNAME,
            DB_SERVER_PASSWORD,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }

    public function Execute(string $sql)
    {
        $stmt = $this->pdo->query($sql);
        $rows = ($stmt !== false && $stmt->columnCount() > 0) ? $stmt->fetchAll() : [];
        return new class($rows) {
            public array $fields = [];
            public bool $EOF = true;
            private array $rows;
            private int $pos = 0;

            public function __construct(array $rows)
            {
                $this->rows = array_values($rows);
                $this->sync();
            }

            private function sync(): void
            {
                $this->EOF = $this->pos >= count($this->rows);
                $this->fields = $this->EOF ? [] : $this->rows[$this->pos];
            }

            public function MoveNext(): void
            {
                $this->pos++;
                $this->sync();
            }
        };
    }
}

$GLOBALS['db'] = new ZenxHouseCleaningCliDb();
require $pluginDir . '/admin/includes/classes/ZenxHouseCleaning.php';

$run = in_array('--run', $argv, true);
$settings = ZenxHouseCleaning::settings();
echo '[' . date('Y-m-d H:i:s') . '] zenX House Cleaning mode=' . ($run ? 'run' : 'dry-run')
    . ' master=' . ($settings['master_enabled'] ? 'on' : 'off') . "\n";

if (!$run) {
    foreach (ZenxHouseCleaning::dryRun() as $key => $row) {
        $def = ZenxHouseCleaning::modules()[$key];
        echo '- ' . $def['label'] . ': ' . ($row['installed']
            ? $row['total'] . ' records, ' . $row['archive'] . ' would archive, ' . $row['purge'] . ' would purge'
            : 'not installed') . "\n";
    }
    echo "Dry run only. Nothing archived or purged.\n";
    exit(0);
}

$summary = ZenxHouseCleaning::run('cron');
if (empty($summary['master_enabled'])) {
    echo "Master switch is off. Nothing archived or purged.\n";
    exit(0);
}
foreach ($summary['modules'] as $key => $r) {
    echo '- ' . ZenxHouseCleaning::modules()[$key]['label'] . ': archived ' . $r['archived']
        . ', purged ' . $r['purged']
        . ($r['export_file'] !== '' ? ', export ' . basename($r['export_file']) : '')
        . ($r['note'] !== '' ? ' (' . $r['note'] . ')' : '') . "\n";
}
exit(0);
