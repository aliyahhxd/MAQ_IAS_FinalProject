<?php
// ============================================================
// includes/audit.php — Audit Logging (append-only)
// ============================================================
require_once __DIR__ . '/../config/db.php';

class AuditLog {
    public const ACTION_REGISTER      = 'REGISTER';
    public const ACTION_LOGIN_SUCCESS = 'LOGIN_SUCCESS';
    public const ACTION_LOGIN_FAILED  = 'LOGIN_FAILED';
    public const ACTION_LOGOUT        = 'LOGOUT';
    public const ACTION_PROFILE_UPDATE = 'PROFILE_UPDATE';
    public const ACTION_PROFILE_DELETE = 'PROFILE_DELETE';
    public const ACTION_ADMIN_VIEW_LOGS = 'ADMIN_VIEW_LOGS';
    public const ACTION_AUDIT_LOGS_CLEARED = 'AUDIT_LOGS_CLEARED';
    public const ACTION_UNAUTHORIZED_ACCESS = 'UNAUTHORIZED_ACCESS';

    public const STATUS_SUCCESS = 'SUCCESS';
    public const STATUS_FAILED  = 'FAILED';
    public const STATUS_WARNING = 'WARNING';

    /**
     * Write an audit log entry.
     * This class only inserts new records (append-only).
     */
    public static function write(
        string $action,
        string $status = self::STATUS_SUCCESS,
        string $description = '',
        ?int $userId = null,
        string $userEmail = ''
    ): void {
        try {
            $db    = getDB();
            $ip    = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';

            $description = mb_substr($description, 0, 1000);
            $userEmail   = mb_substr($userEmail, 0, 255);
            $agent       = mb_substr($agent, 0, 500);

            $stmt = $db->prepare(
                "INSERT INTO audit_logs
                    (user_id, user_email, action, description, ip_address, user_agent, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())"
            );
            $stmt->bind_param(
                'issssss',
                $userId,
                $userEmail,
                $action,
                $description,
                $ip,
                $agent,
                $status
            );
            $stmt->execute();
            $stmt->close();
        } catch (Throwable $e) {
            error_log('AUDIT LOG FAILED: ' . $e->getMessage() . ' | Action: ' . $action . ' | User: ' . $userEmail);
        }
    }

    public static function logRegistration(int $userId, string $email, string $description = 'Member enrolled in gym membership'): void {
        self::write(self::ACTION_REGISTER, self::STATUS_SUCCESS, $description, $userId, $email);
    }

    public static function logLoginSuccess(int $userId, string $email, string $description = 'Member clocked in for workout'): void {
        self::write(self::ACTION_LOGIN_SUCCESS, self::STATUS_SUCCESS, $description, $userId, $email);
    }

    public static function logLoginFailed(string $email, string $description = 'Invalid credentials'): void {
        self::write(self::ACTION_LOGIN_FAILED, self::STATUS_FAILED, $description, null, $email);
    }

    public static function logLogout(?int $userId, string $email, string $description = 'Member clocked out'): void {
        self::write(self::ACTION_LOGOUT, self::STATUS_SUCCESS, $description, $userId, $email);
    }

    public static function logProfileUpdate(int $userId, string $email, bool $passwordChanged = false): void {
        $description = $passwordChanged
            ? 'Member information updated (Verification Required, password changed)'
            : 'Member information updated (Verification Required)';
        self::write(self::ACTION_PROFILE_UPDATE, self::STATUS_SUCCESS, $description, $userId, $email);
    }

    public static function logProfileDeletion(int $userId, string $email, string $status = self::STATUS_SUCCESS, string $description = 'User deleted own account'): void {
        self::write(self::ACTION_PROFILE_DELETE, $status, $description, $userId, $email);
    }

    /**
     * Fetch logs — should be called from admin-only pages.
     */
    public static function getLogs(array $filters = [], int $limit = 200, int $offset = 0): array {
        $db = getDB();
        $where = ['1=1'];
        $types = '';
        $params = [];

        if (!empty($filters['action'])) {
            $where[] = 'action = ?';
            $types .= 's';
            $params[] = $filters['action'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'status = ?';
            $types .= 's';
            $params[] = $filters['status'];
        }
        if (!empty($filters['email'])) {
            $where[] = 'user_email LIKE ?';
            $types .= 's';
            $params[] = '%' . $filters['email'] . '%';
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'created_at >= ?';
            $types .= 's';
            $params[] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'created_at <= ?';
            $types .= 's';
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        $sql = "SELECT * FROM audit_logs WHERE " . implode(' AND ', $where) . " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $types .= 'ii';
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();

        $result = $stmt->get_result();
        $logs = [];
        while ($row = $result->fetch_assoc()) {
            $logs[] = $row;
        }
        $stmt->close();
        return $logs;
    }

    public static function countLogs(array $filters = []): int {
        $db = getDB();
        $where = ['1=1'];
        $types = '';
        $params = [];

        if (!empty($filters['action'])) {
            $where[] = 'action = ?';
            $types .= 's';
            $params[] = $filters['action'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'status = ?';
            $types .= 's';
            $params[] = $filters['status'];
        }
        if (!empty($filters['email'])) {
            $where[] = 'user_email LIKE ?';
            $types .= 's';
            $params[] = '%' . $filters['email'] . '%';
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'created_at >= ?';
            $types .= 's';
            $params[] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'created_at <= ?';
            $types .= 's';
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        $sql = "SELECT COUNT(*) AS total FROM audit_logs WHERE " . implode(' AND ', $where);
        $stmt = $db->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();

        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (int)($row['total'] ?? 0);
    }
}
