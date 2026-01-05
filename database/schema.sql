-- Daybook / Daybook Application Database Schema
-- Created: 2026-01-05

-- Create database
CREATE DATABASE IF NOT EXISTS daybook CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE daybook;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    role ENUM('admin', 'user') DEFAULT 'user',
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- People/Parties table
CREATE TABLE IF NOT EXISTS people (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    notes TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_name (name)
) ENGINE=InnoDB;

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    name VARCHAR(50) NOT NULL,
    color VARCHAR(7) DEFAULT '#6366f1',
    icon VARCHAR(50) DEFAULT 'folder',
    type ENUM('income', 'expense', 'both') DEFAULT 'both',
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB;

-- Transactions table
CREATE TABLE IF NOT EXISTS transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    person_id INT NOT NULL,
    type ENUM('lent', 'received', 'paid', 'got_paid') NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    date DATE NOT NULL,
    category_id INT,
    payment_mode ENUM('cash', 'upi', 'bank', 'card', 'other') DEFAULT 'cash',
    reference_no VARCHAR(100),
    notes TEXT,
    is_settled BOOLEAN DEFAULT FALSE,
    settled_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (person_id) REFERENCES people(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_person_id (person_id),
    INDEX idx_date (date),
    INDEX idx_type (type)
) ENGINE=InnoDB;

-- Session tokens for remember me functionality
CREATE TABLE IF NOT EXISTS user_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (token)
) ENGINE=InnoDB;

-- Activity log for audit trail
CREATE TABLE IF NOT EXISTS activity_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    action VARCHAR(50) NOT NULL,
    entity_type VARCHAR(50),
    entity_id INT,
    details JSON,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- Insert default admin user (password: admin123)
INSERT INTO users (username, email, password_hash, full_name, role) VALUES 
('admin', 'admin@daybook.local', '$2y$10$MlYqqqjTR/mErk6I.nyeJukkfK2vnyRE/21NDdwUdGS29qw5/9TaS', 'Administrator', 'admin');

-- Insert default categories for admin user
INSERT INTO categories (user_id, name, color, icon, type, is_default) VALUES 
(1, 'Loan', '#ef4444', 'banknotes', 'both', TRUE),
(1, 'Salary', '#22c55e', 'briefcase', 'income', TRUE),
(1, 'Business', '#3b82f6', 'building-office', 'both', TRUE),
(1, 'Personal', '#8b5cf6', 'user', 'both', TRUE),
(1, 'Investment', '#f59e0b', 'chart-bar', 'both', TRUE),
(1, 'Emergency', '#ec4899', 'exclamation-triangle', 'expense', TRUE),
(1, 'Other', '#6b7280', 'ellipsis-horizontal', 'both', TRUE);

-- User settings table for notifications
CREATE TABLE IF NOT EXISTS user_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL UNIQUE,
    telegram_bot_token VARCHAR(100),
    telegram_chat_id VARCHAR(50),
    notify_on_transaction BOOLEAN DEFAULT TRUE,
    notify_on_due_reminder BOOLEAN DEFAULT TRUE,
    notify_daily_summary BOOLEAN DEFAULT FALSE,
    due_reminder_days INT DEFAULT 7,
    theme VARCHAR(20) DEFAULT 'system',
    currency_symbol VARCHAR(10) DEFAULT 'INR',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default settings for admin
INSERT INTO user_settings (user_id, currency_symbol) VALUES (1, '₹');

-- View for person balances
CREATE OR REPLACE VIEW person_balances AS
SELECT 
    p.id,
    p.user_id,
    p.name,
    p.phone,
    p.notes,
    p.is_active,
    COALESCE(SUM(CASE WHEN t.type = 'lent' THEN t.amount ELSE 0 END), 0) as total_lent,
    COALESCE(SUM(CASE WHEN t.type = 'received' THEN t.amount ELSE 0 END), 0) as total_received,
    COALESCE(SUM(CASE WHEN t.type = 'paid' THEN t.amount ELSE 0 END), 0) as total_paid,
    COALESCE(SUM(CASE WHEN t.type = 'got_paid' THEN t.amount ELSE 0 END), 0) as total_got_paid,
    COALESCE(SUM(CASE 
        WHEN t.type IN ('lent', 'paid') THEN t.amount 
        WHEN t.type IN ('received', 'got_paid') THEN -t.amount 
        ELSE 0 
    END), 0) as balance
FROM people p
LEFT JOIN transactions t ON p.id = t.person_id AND t.is_settled = FALSE
GROUP BY p.id, p.user_id, p.name, p.phone, p.notes, p.is_active;
