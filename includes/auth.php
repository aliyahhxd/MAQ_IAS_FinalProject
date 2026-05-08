<?php
// includes/auth.php — Complete MAQ Authentication System

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/encryption.php';
require_once __DIR__ . '/audit.php';

class Auth {
    private static function ensureSessionStarted(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function isLoggedIn(): bool {
        self::ensureSessionStarted();
        if (!(isset($_SESSION['logged_in'], $_SESSION['user_id']) && $_SESSION['logged_in'] === true)) {
            return false;
        }
        if (!self::isUserActive((int)$_SESSION['user_id'])) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            session_destroy();
            return false;
        }
        return true;
    }

    private static function isUserActive(int $userId): bool {
        if ($userId <= 0) {
            return false;
        }
        $db = getDB();
        $stmt = $db->prepare("SELECT is_active FROM users WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return isset($row['is_active']) && (int)$row['is_active'] === 1;
    }

    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            $isApi = strpos($_SERVER['REQUEST_URI'] ?? '', '/maq/api/') === 0;
            if ($isApi) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Account disabled. Please contact the administrator.'
                ]);
                exit;
            }
            header('Location: /maq/index.php?error=account_disabled');
            exit;
        }
    }

    public static function requireRole($role) {
        self::requireLogin();

        $user = self::currentUser();

        if (!$user || $user['role_name'] !== $role) {
            AuditLog::write(
                AuditLog::ACTION_UNAUTHORIZED_ACCESS,
                AuditLog::STATUS_WARNING,
                'Access Denied: Trainer or Manager credentials required.',
                $_SESSION['user_id'] ?? null,
                $_SESSION['user_email'] ?? ''
            );
            header('Location: /maq/pages/403.php');
            exit;
        }
    }

    public static function currentUser() {
        self::ensureSessionStarted();

        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        $db = getDB();

        // FIXED QUERY
        $stmt = $db->prepare("
        SELECT
            u.*,
            r.name AS role_name,
            r.label AS role_label
        FROM users u
        JOIN roles r ON u.role_id = r.id
        WHERE u.id = ?
    ");

        $stmt->bind_param('i', $_SESSION['user_id']);
        $stmt->execute();

        $user = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        if ($user) {
            $user['contact_number'] = Crypto::decrypt($user['contact_number'] ?? '');
            $user['address'] = Crypto::decrypt($user['address'] ?? '');
            $user['birthdate'] = Crypto::decrypt($user['birthdate'] ?? '');
        }

        return $user;
    }

    public static function login($email, $password, $selectedRole) {
        self::ensureSessionStarted();

        $db = getDB();
        $selectedRole = strtolower(trim((string)$selectedRole));
        if (!in_array($selectedRole, ['admin', 'user'], true)) {
            return [
                'success' => false,
                'message' => 'Please select a valid role'
            ];
        }

        // FIXED QUERY
        $stmt = $db->prepare("
            SELECT 
                u.*,
                r.name AS role_name
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.email = ?
        ");

        $stmt->bind_param('s', $email);
        $stmt->execute();

        $user = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        // VERIFY PASSWORD + SELECTED ROLE
        if ($user && isset($user['is_active']) && (int)$user['is_active'] !== 1) {
            AuditLog::write(
                AuditLog::ACTION_LOGIN_FAILED,
                AuditLog::STATUS_FAILED,
                'Blocked login attempt: account disabled',
                (int)$user['id'],
                (string)$user['email']
            );
            return [
                'success' => false,
                'message' => 'Account disabled. Please contact the administrator.',
                'http_status' => 403
            ];
        }

        if ($user && Crypto::verify($password, $user['password_hash']) && $user['role_name'] === $selectedRole) {

            session_regenerate_id(true);

            $_SESSION['logged_in'] = true;
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['role_name'] = $user['role_name'];

            // LOG SUCCESSFUL LOGIN (Gym wording)
            AuditLog::logLoginSuccess(
                (int)$user['id'],
                $user['email'],
                'Member ' . ($user['full_name'] ?? $user['email']) . ' clocked in for workout.'
            );

            return [
                'success' => true,
                'user' => $user
            ];
        }

        // LOG FAILED LOGIN
        AuditLog::logLoginFailed($email);

        return [
            'success' => false,
            'message' => 'Invalid Credentials'
        ];
    }

    public static function register($data) {

        $db = getDB();

        // VALIDATION
        if (
            empty($data['full_name']) ||
            empty($data['email']) ||
            empty($data['password']) ||
            empty($data['contact_number']) ||
            empty($data['address']) ||
            empty($data['birthdate']) ||
            empty($data['security_question']) ||
            empty($data['security_answer'])
        ) {
            return [
                'success' => false,
                'message' => 'All required fields must be filled'
            ];
        }

        // EMAIL VALIDATION
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Invalid email format'
            ];
        }

        // PASSWORD STRENGTH
        $password = $data['password'];
        if (
            strlen($password) < 8 ||
            !preg_match('/[A-Z]/', $password) ||
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/[0-9]/', $password) ||
            !preg_match('/[\W_]/', $password)
        ) {
            return [
                'success' => false,
                'message' => 'Password must be at least 8 chars and include upper, lower, number, and symbol'
            ];
        }

        // PASSWORD MATCH
        if ($data['password'] !== $data['confirm_password']) {
            return [
                'success' => false,
                'message' => 'Passwords do not match'
            ];
        }

        // CHECK IF EMAIL EXISTS
        $stmt = $db->prepare("
            SELECT id 
            FROM users 
            WHERE email = ?
        ");

        $stmt->bind_param('s', $data['email']);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {

            $stmt->close();

            return [
                'success' => false,
                'message' => 'Email already registered'
            ];
        }

        $stmt->close();

        // AGE VALIDATION
        $age = date('Y') - date('Y', strtotime($data['birthdate']));

        if ($age < 13) {
            return [
                'success' => false,
                'message' => 'You must be at least 13 years old'
            ];
        }

        // PH PHONE VALIDATION
        if (!preg_match('/^(\+63|0)9\d{9}$/', $data['contact_number'])) {
            return [
                'success' => false,
                'message' => 'Invalid phone number format'
            ];
        }

        // HASH + ENCRYPT SENSITIVE DATA
        $passwordHash = Crypto::hash($password);
        $contactEnc   = Crypto::encrypt($data['contact_number']);
        $addressEnc   = Crypto::encrypt($data['address']);
        $birthdateEnc = Crypto::encrypt($data['birthdate']);

        $secAnswerHash = Crypto::hash(
            strtolower($data['security_answer'])
        );

        // INSERT USER
        $stmt = $db->prepare("
            INSERT INTO users (
                role_id,
                full_name,
                email,
                password_hash,
                contact_number,
                address,
                birthdate,
                security_question,
                security_answer_hash
            )
            VALUES (
                2,
                ?,
                ?,
                ?,
                ?,
                ?,
                ?,
                ?,
                ?
            )
        ");

        $stmt->bind_param(
            'ssssssss',
            $data['full_name'],
            $data['email'],
            $passwordHash,
            $contactEnc,
            $addressEnc,
            $birthdateEnc,
            $data['security_question'],
            $secAnswerHash
        );

        if ($stmt->execute()) {

            $userId = $db->insert_id;

            $stmt->close();

            AuditLog::logRegistration((int)$userId, $data['email']);

            return [
                'success' => true
            ];
        }

        $stmt->close();

        return [
            'success' => false,
            'message' => 'Registration failed. Please try again.'
        ];
    }

    public static function logout() {
        self::ensureSessionStarted();

        $email = $_SESSION['user_email'] ?? 'Unknown';
        $userId = $_SESSION['user_id'] ?? null;

        // LOG LOGOUT
        AuditLog::logLogout($userId ? (int)$userId : null, $email);

        // DESTROY SESSION SECURELY
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }
}
?>