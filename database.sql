-- ============================================================
-- SignDoc - Digital Signature System
-- Database Schema
-- MySQL 5.7+ / MariaDB 10.3+
-- ============================================================

CREATE DATABASE IF NOT EXISTS signdoc CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE signdoc;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    public_key TEXT NOT NULL,
    private_key_file VARCHAR(255) NOT NULL COMMENT 'Filename of AES-256 encrypted .pem in /keys/',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_login DATETIME NULL,
    is_active TINYINT(1) DEFAULT 1,
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Documents Table
CREATE TABLE IF NOT EXISTS documents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    stored_filename VARCHAR(255) NOT NULL COMMENT 'Random filename on disk',
    file_type ENUM('pdf','txt') NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    sha256_hash VARCHAR(64) NOT NULL COMMENT 'SHA-256 hex hash of original file',
    uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_hash (sha256_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Signatures Table
CREATE TABLE IF NOT EXISTS signatures (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    document_id INT UNSIGNED NOT NULL,
    signer_id INT UNSIGNED NOT NULL,
    sig_filename VARCHAR(255) NOT NULL COMMENT '.sig file stored in /signatures/',
    signature_hash VARCHAR(64) NOT NULL COMMENT 'SHA-256 of signature bytes',
    signed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    algorithm VARCHAR(50) DEFAULT 'SHA256withRSA',
    notes TEXT NULL,
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
    FOREIGN KEY (signer_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_document_id (document_id),
    INDEX idx_signer_id (signer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Verification Log Table
CREATE TABLE IF NOT EXISTS verification_log (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    document_id INT UNSIGNED NOT NULL,
    signature_id INT UNSIGNED NOT NULL,
    verified_by INT UNSIGNED NOT NULL,
    verified_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    result ENUM('VALID','INVALID','MODIFIED') NOT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    notes TEXT NULL,
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
    FOREIGN KEY (signature_id) REFERENCES signatures(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_document_id (document_id),
    INDEX idx_result (result)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
