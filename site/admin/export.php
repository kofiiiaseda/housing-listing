<?php
require __DIR__ . '/init.php';
require __DIR__ . '/report-queries.php';
$reports = report_queries();
$key = query_param('report');
if (!isset($reports[$key])) {
    http_response_code(404);
    exit('Unknown report.');
}
$rows = db()->query($reports[$key]['sql'])->fetchAll();
log_activity((int) $admin['id'], 'export', 'Exported ' . $key . ' report');
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="rds-' . $key . '-' . date('Y-m-d') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
if ($rows) {
    fputcsv($out, array_keys($rows[0]), ',', '"', '\\');
    foreach ($rows as $row) {
        $safe = array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $row);
        fputcsv($out, $safe, ',', '"', '\\');
    }
}
fclose($out);
