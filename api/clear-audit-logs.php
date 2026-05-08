<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/encryption.php';

header('Content-Type: application/json');
Auth::requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$password = trim((string)($_POST['password'] ?? ''));
if ($password === '') {
    echo json_encode(['success' => false, 'message' => 'Password is required.']);
    exit;
}

$admin = Auth::currentUser();
if (!$admin || ($admin['role_name'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden.']);
    exit;
}

try {
    $db = getDB();
    $adminId = (int)$admin['id'];

    $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ? AND role_id = 1 AND is_active = 1 LIMIT 1");
    $stmt->bind_param('i', $adminId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row || !Crypto::verify($password, $row['password_hash'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Incorrect password.']);
        exit;
    }

    // Permanent maintenance trail (survives audit table clears).
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    $line = sprintf(
        "[%s] AUDIT_LOGS_CLEAR_REQUEST admin_id=%d email=%s ip=%s ua=%s\n",
        date('Y-m-d H:i:s'),
        $adminId,
        (string)($admin['email'] ?? ''),
        $ip,
        str_replace(["\r", "\n"], ' ', $ua)
    );
    $logDir = realpath(__DIR__ . '/../logs');
    if ($logDir === false) {
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }
    }
    @file_put_contents($logDir . DIRECTORY_SEPARATOR . 'audit-maintenance.log', $line, FILE_APPEND);

    // Clear logs.
    $db->query("DELETE FROM audit_logs");

    // Reinsert final clear entry so table still shows who cleared it.
    AuditLog::write(
        AuditLog::ACTION_AUDIT_LOGS_CLEARED,
        AuditLog::STATUS_WARNING,
        'Admin cleared all audit logs',
        $adminId,
        (string)($admin['email'] ?? '')
    );

    echo json_encode(['success' => true, 'message' => 'Audit logs cleared successfully.']);
} catch (Throwable $e) {
    http_response_code(500);
    error_log('CLEAR_AUDIT_LOGS FAILED: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to clear audit logs.']);
}
