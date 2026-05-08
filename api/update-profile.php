<?php
// ============================================================
// api/update-profile.php — Update User Profile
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

$db  = getDB();
$uid = $_SESSION['user_id'];

// ── Input validation ───────────────────────────────────────
$fullName  = Crypto::sanitize($_POST['full_name']  ?? '');
$contact   = Crypto::sanitize($_POST['contact_number'] ?? '');
$address   = Crypto::sanitize($_POST['address']    ?? '');
$birthdate = $_POST['birthdate'] ?? '';
$secQ      = Crypto::sanitize($_POST['security_question'] ?? '');
$secA      = trim($_POST['security_answer'] ?? '');
$newPwd    = $_POST['new_password']         ?? '';
$confPwd   = $_POST['confirm_new_password'] ?? '';

if (empty($fullName) || empty($contact) || empty($address) || empty($birthdate) || empty($secQ)) {
    echo json_encode(['success' => false, 'message' => 'All required fields must be filled.']);
    exit;
}

// Validate phone
if (!preg_match('/^(\+63|0)9\d{9}$/', $contact)) {
    echo json_encode(['success' => false, 'message' => 'Invalid contact number format.']);
    exit;
}

// Validate birthdate
$age = (int)date('Y') - (int)date('Y', strtotime($birthdate));
if ($age < 13) {
    echo json_encode(['success' => false, 'message' => 'You must be at least 13 years old.']);
    exit;
}

// ── Build update fields ────────────────────────────────────
$contactEnc   = Crypto::encrypt($contact);
$addressEnc   = Crypto::encrypt($address);
$birthdateEnc = Crypto::encrypt($birthdate);

$setClauses = [
    "full_name      = ?",
    "contact_number = ?",
    "address        = ?",
    "birthdate      = ?",
    "security_question = ?",
];
$types  = 'sssss';
$params = [$fullName, $contactEnc, $addressEnc, $birthdateEnc, $secQ];

// Optional: update security answer
if (!empty($secA)) {
    $setClauses[] = "security_answer_hash = ?";
    $types       .= 's';
    $params[]     = Crypto::hash(strtolower($secA));
}

// Optional: change password
if (!empty($newPwd)) {
    // Validate strength
    if (strlen($newPwd) < 8 ||
        !preg_match('/[A-Z]/', $newPwd) ||
        !preg_match('/[a-z]/', $newPwd) ||
        !preg_match('/[0-9]/', $newPwd) ||
        !preg_match('/[\W_]/', $newPwd)) {
        echo json_encode(['success' => false, 'message' => 'New password does not meet strength requirements.']);
        exit;
    }
    if ($newPwd !== $confPwd) {
        echo json_encode(['success' => false, 'message' => 'New passwords do not match.']);
        exit;
    }
    $setClauses[] = "password_hash = ?";
    $types       .= 's';
    $params[]     = Crypto::hash($newPwd);
}

// Append user ID
$types   .= 'i';
$params[] = $uid;

$sql  = "UPDATE users SET " . implode(', ', $setClauses) . " WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);

if ($stmt->execute()) {
    $stmt->close();
    // Sync session name
    $_SESSION['user_name'] = $fullName;

    AuditLog::logProfileUpdate((int)$uid, $_SESSION['user_email'], !empty($newPwd));

    echo json_encode(['success' => true, 'message' => 'Profile updated successfully.']);
} else {
    $err = $db->error;
    $stmt->close();
    error_log("Profile update error: $err");
    AuditLog::write(
        AuditLog::ACTION_PROFILE_UPDATE,
        AuditLog::STATUS_FAILED,
        "Update failed: $err",
        (int)$uid,
        $_SESSION['user_email']
    );
    echo json_encode(['success' => false, 'message' => 'Update failed. Please try again.']);
}
