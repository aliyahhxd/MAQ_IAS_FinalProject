-- ============================================================
-- MAQ Gym Management System — Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS maq_auth CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE maq_auth;

-- Drop existing tables if they exist
DROP TABLE IF EXISTS user_sessions;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;

-- Roles table
CREATE TABLE roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    label VARCHAR(100) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;

-- Seed roles
INSERT IGNORE INTO roles (name, label) VALUES 
    ('admin', 'Gym Manager'),
    ('user', 'Gym Member');

-- Users table
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id INT UNSIGNED NOT NULL DEFAULT 2,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    profile_photo VARCHAR(255) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    contact_number VARCHAR(255),
    address TEXT,
    birthdate VARCHAR(255),
    security_question VARCHAR(500) NOT NULL,
    security_answer_hash VARCHAR(255) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE RESTRICT
) ENGINE = InnoDB;

-- Audit logs table
CREATE TABLE audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED,
    user_email VARCHAR(255),
    action ENUM(
        'REGISTER', 'LOGIN_SUCCESS', 'LOGIN_FAILED', 'LOGOUT',
        'PROFILE_UPDATE', 'PROFILE_DELETE', 'ADMIN_VIEW_LOGS', 'AUDIT_LOGS_CLEARED', 'UNAUTHORIZED_ACCESS'
    ) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent VARCHAR(500),
    status ENUM('SUCCESS', 'FAILED', 'WARNING') NOT NULL DEFAULT 'SUCCESS',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE = InnoDB;

DELIMITER $$
CREATE TRIGGER trg_audit_logs_no_update
BEFORE UPDATE ON audit_logs
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'audit_logs is append-only: UPDATE is not allowed';
END$$

CREATE TRIGGER trg_audit_logs_no_delete
BEFORE DELETE ON audit_logs
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'audit_logs is append-only: DELETE is not allowed';
END$$
DELIMITER ;

-- Sessions table
CREATE TABLE user_sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    ip_address VARCHAR(45),
    user_agent VARCHAR(500),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_activity DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Seed admin account (mica@maq.com / admin)
INSERT IGNORE INTO users (
    role_id, full_name, email, password_hash, 
    contact_number, address, birthdate, 
    security_question, security_answer_hash
) VALUES (
    1, 'Gym Manager',
    'mica@maq.com',
    '$2y$12$W8z7Y5vK3nP9mQ2rT4uX6e0jL8kD0fH2bN4pR6tV8xZ0aC2eE4gG6iI0kK2mM4oO6qQ8sS0uU2wW4yY6zZ8',
    '', '', '',
    'What is the system name?',
    '$2y$12$LQv3c1yqBWVHxkd0LFttke0qP0E8O.ZMpY9HVHVtJk5Gy9Pxnvsei'
);

CREATE INDEX idx_audit_logs_created ON audit_logs(created_at);
CREATE INDEX idx_audit_logs_action ON audit_logs(action);
CREATE INDEX idx_audit_logs_user ON audit_logs(user_id, user_email);