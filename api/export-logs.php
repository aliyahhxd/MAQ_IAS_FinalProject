<?php
// ============================================================
// api/export-logs.php — Export Audit Logs to CSV
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';

Auth::requireRole('admin');
$user = Auth::currentUser();

if (($_GET['export'] ?? '') !== 'csv') {
    die("Invalid request.");
}

// Log this action
AuditLog::write('ADMIN_VIEW_LOGS', 'SUCCESS', 'Admin exported audit logs to CSV', $user['id'], $user['email']);

$filters = [
    'action'    => $_GET['action']    ?? '',
    'status'    => $_GET['status']    ?? '',
    'email'     => $_GET['email']     ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to'   => $_GET['date_to']   ?? '',
];
$filters = array_filter($filters); // remove empty

// Get all matching logs (no limit for export)
$logs = AuditLog::getLogs($filters, 100000, 0);

$filename = "audit_logs_export_" . date('Ymd_His') . ".csv";

// Output headers
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// Add BOM for UTF-8 compatibility in Excel
fputs($output, $bom =(chr(0xEF) . chr(0xBB) . chr(0xBF)));

// CSV Headers
fputcsv($output, ['ID', 'Date/Time', 'User ID', 'User Email', 'Action', 'Status', 'Description', 'IP Address', 'User Agent']);

// CSV Data
foreach ($logs as $log) {
    fputcsv($output, [
        $log['id'],
        $log['created_at'],
        $log['user_id'],
        $log['user_email'],
        $log['action'],
        $log['status'],
        $log['description'],
        $log['ip_address'],
        $log['user_agent']
    ]);
}

fclose($output);
exit;
