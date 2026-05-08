<?php
// ============================================================
// api/delete-account.php — Delete Own Account (verified)
// ============================================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/encryption.php';
require_once __DIR__ . '/../includes/audit.php';

header('Content-Type: application/json');
Auth::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$secAnswer = strtolower(trim($_POST['security_answer'] ?? ''));
if (empty($secAnswer)) {
    echo json_encode(['success' => false, 'message' => 'Security answer is required.']);
    exit;
}

$db  = getDB();
$uid = $_SESSION['user_id'];

// Fetch security answer hash
$stmt = $db->prepare("SELECT security_answer_hash, email, role_id FROM users WHERE id = ?");
$stmt->bind_param('i', $uid);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Account not found.']);
    exit;
}

// Admins cannot delete their own account through this endpoint
if ((int)$row['role_id'] === 1) {
    AuditLog::logProfileDeletion(
        (int)$uid,
        $row['email'],
        AuditLog::STATUS_FAILED,
        'Admin attempted self-deletion (blocked)'
    );
    echo json_encode(['success' => false, 'message' => 'Admin accounts cannot be self-deleted.']);
    exit;
}

// Verify security answer
if (!Crypto::verify($secAnswer, $row['security_answer_hash'])) {
    AuditLog::logProfileDeletion(
        (int)$uid,
        $row['email'],
        AuditLog::STATUS_FAILED,
        'Wrong security answer on delete attempt'
    );
    echo json_encode(['success' => false, 'message' => 'Incorrect security answer.']);
    exit;
}

// Log BEFORE deletion (so user_id still exists for FK)
AuditLog::logProfileDeletion(
    (int)$uid,
    $row['email'],
    AuditLog::STATUS_SUCCESS,
    "User deleted own account: {$row['email']}"
);

// Delete user — cascades to user_sessions; audit_logs FK is SET NULL
$stmt2 = $db->prepare("DELETE FROM users WHERE id = ? AND role_id != 1");
$stmt2->bind_param('i', $uid);

if ($stmt2->execute()) {
    $stmt2->close();
    // Destroy session + expire cookie so the user is fully logged out.
    session_unset();
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
    echo json_encode(['success' => true]);
} else {
    $stmt2->close();
    echo json_encode(['success' => false, 'message' => 'Deletion failed. Please try again.']);
}
