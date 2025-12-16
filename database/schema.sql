-- Network Port Analyzer Database Schema
-- For Authorized Security Testing Only

CREATE DATABASE IF NOT EXISTS network_port_analyzer
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE network_port_analyzer;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    role ENUM('admin', 'analyst', 'user') DEFAULT 'user',
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Scan History Table
CREATE TABLE IF NOT EXISTS scan_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    target VARCHAR(255) NOT NULL,
    target_type ENUM('ipv4', 'ipv6', 'domain') NOT NULL,
    scan_mode ENUM('quick', 'standard', 'full') NOT NULL,
    port_range VARCHAR(50),
    scan_status ENUM('pending', 'running', 'completed', 'failed', 'cancelled') DEFAULT 'pending',
    total_ports INT DEFAULT 0,
    scanned_ports INT DEFAULT 0,
    open_ports INT DEFAULT 0,
    closed_ports INT DEFAULT 0,
    filtered_ports INT DEFAULT 0,
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    duration INT DEFAULT 0 COMMENT 'Duration in seconds',
    error_message TEXT NULL,
    ip_address VARCHAR(45) COMMENT 'User IP address',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_target (target),
    INDEX idx_scan_status (scan_status),
    INDEX idx_started_at (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Scan Results Table
CREATE TABLE IF NOT EXISTS scan_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    scan_id INT NOT NULL,
    port INT NOT NULL,
    protocol VARCHAR(10) DEFAULT 'tcp',
    status ENUM('open', 'closed', 'filtered') NOT NULL,
    service VARCHAR(50),
    version VARCHAR(100),
    banner TEXT,
    risk_level ENUM('Critical', 'High', 'Medium', 'Low', 'Info') DEFAULT 'Info',
    response_time INT COMMENT 'Response time in milliseconds',
    scanned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (scan_id) REFERENCES scan_history(id) ON DELETE CASCADE,
    INDEX idx_scan_id (scan_id),
    INDEX idx_port (port),
    INDEX idx_status (status),
    INDEX idx_risk_level (risk_level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rate Limiting Table
CREATE TABLE IF NOT EXISTS rate_limits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action_type VARCHAR(50) NOT NULL,
    action_count INT DEFAULT 1,
    window_start TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_action (user_id, action_type),
    INDEX idx_window (window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Session Management Table
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    csrf_token VARCHAR(64),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expires_at TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit Log Table
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    target VARCHAR(255),
    details TEXT,
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (username, email, password_hash, full_name, role, status)
VALUES (
    'admin',
    'admin@localhost',
    '$2y$10$C./iIncZ2LHKNV4jWSj5WeTXKtkK9myipLBJAUBeGU.m1.mssVYjy', -- Password: Admin@123
    'System Administrator',
    'admin',
    'active'
) ON DUPLICATE KEY UPDATE id=id;

INSERT INTO users (username, email, password_hash, full_name, role, status)
VALUES (
    'testuser',
    'test@localhost',
    '$2y$10$iYVspBkE.tZaITYgvDdreehNyrUVAPlKV889dZ1fLt9aCisu2ypne', -- Password: Test@123
    'Test User',
    'analyst',
    'active'
) ON DUPLICATE KEY UPDATE id=id;
