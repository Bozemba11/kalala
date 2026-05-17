<?php
// ============================================================
// api/archive_stale.php — CLI/Cron script only
// Schedule: 0 2 * * * php /var/www/html/lost-found-aru/api/archive_stale.php
// ============================================================

// Block browser access
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("CLI only.");
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

$pdo = db();
$stmt = $pdo->prepare("
    UPDATE items
    SET status = 'archived'
    WHERE status = 'open'
    AND created_at < NOW() - INTERVAL ? DAY
");
$stmt->execute([ARCHIVE_AFTER_DAYS]);
$count = $stmt->rowCount();

$log_dir  = __DIR__ . '/../logs/';
if (!is_dir($log_dir)) mkdir($log_dir, 0755, true);

$log_line = "[" . date('Y-m-d H:i:s') . "] Archived $count stale item(s) (older than " . ARCHIVE_AFTER_DAYS . " days).\n";
file_put_contents($log_dir . 'archive.log', $log_line, FILE_APPEND);

echo $log_line;
