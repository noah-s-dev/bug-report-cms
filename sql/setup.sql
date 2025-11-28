-- Bug Report CMS Database Setup Script
-- This script creates the database, tables, indexes, and sample data

-- Create database
CREATE DATABASE IF NOT EXISTS bug_report_cms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bug_report_cms;

-- Drop tables if they exist (for clean setup)
DROP TABLE IF EXISTS bug_reports;
DROP TABLE IF EXISTS users;

-- Create users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'tester', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_role (role)
);

-- Create bug_reports table
CREATE TABLE bug_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    severity ENUM('low', 'medium', 'high', 'critical') NOT NULL,
    status ENUM('open', 'in_progress', 'resolved', 'closed') DEFAULT 'open',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    reported_by INT NOT NULL,
    assigned_to INT NULL,
    steps_to_reproduce TEXT,
    expected_result TEXT,
    actual_result TEXT,
    environment VARCHAR(200),
    browser VARCHAR(100),
    os VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_severity (severity),
    INDEX idx_priority (priority),
    INDEX idx_reported_by (reported_by),
    INDEX idx_assigned_to (assigned_to),
    INDEX idx_created_at (created_at),
    INDEX idx_updated_at (updated_at)
);

-- Insert sample users
-- Password for all users is 'password123' (hashed using PHP password_hash)
INSERT INTO users (username, email, password_hash, full_name, role) VALUES
('admin', 'admin@bugcms.com', '$2y$10$ah4y2/j1tkw0.ja3TYKnbeRG6uUyIyHVJodweaXaGNjlcud0n.g/C', 'System Administrator', 'admin'),
('john_tester', 'john@bugcms.com', '$2y$10$OiF56Y76oQG305B8lmt.uu65jaBYiPlkTPJrlZLmL5szzUqLMOPry', 'John Smith', 'tester'),
('jane_dev', 'jane@bugcms.com', '$2y$10$u2m3aA6p0PPwotoTpl9P3.OosYRFTOaS32WbF2VfQ8TeERsNAr4c6', 'Jane Doe', 'user'),
('mike_qa', 'mike@bugcms.com', '$2y$10$sBgPmHKb5pYFlh4OSAzHj.z2100IuE3jHYeJfk5zhrqKj2LZgIIze', 'Mike Johnson', 'tester');

-- Insert sample bug reports
INSERT INTO bug_reports (
    title, description, severity, status, priority, reported_by, assigned_to,
    steps_to_reproduce, expected_result, actual_result, environment, browser, os
) VALUES
(
    'Login button not responding on mobile',
    'The login button becomes unresponsive when accessed from mobile devices. Users cannot log into the system.',
    'high',
    'open',
    'high',
    2,
    3,
    '1. Open the application on a mobile device\n2. Navigate to login page\n3. Enter valid credentials\n4. Tap the login button',
    'User should be logged in and redirected to dashboard',
    'Login button does not respond to touch events',
    'Mobile Safari, iOS 15',
    'Safari 15.0',
    'iOS 15.2'
),
(
    'Search results showing incorrect data',
    'When searching for bug reports, the results include reports that do not match the search criteria.',
    'medium',
    'in_progress',
    'medium',
    2,
    3,
    '1. Go to bug reports page\n2. Enter search term "login"\n3. Click search button',
    'Only bug reports containing "login" should be displayed',
    'Results include unrelated bug reports',
    'Chrome 96, Windows 10',
    'Chrome 96.0',
    'Windows 10'
),
(
    'Page loading very slowly',
    'The dashboard page takes more than 10 seconds to load, causing poor user experience.',
    'medium',
    'open',
    'low',
    4,
    NULL,
    '1. Log into the system\n2. Navigate to dashboard\n3. Observe loading time',
    'Dashboard should load within 3 seconds',
    'Dashboard takes 10+ seconds to load',
    'Firefox 95, Ubuntu 20.04',
    'Firefox 95.0',
    'Ubuntu 20.04'
),
(
    'Critical security vulnerability in user authentication',
    'SQL injection vulnerability discovered in the login form that allows unauthorized access.',
    'critical',
    'resolved',
    'high',
    1,
    3,
    '1. Go to login page\n2. Enter SQL injection payload in username field\n3. Submit form',
    'Login should fail with invalid credentials',
    'Unauthorized access granted to admin panel',
    'All browsers',
    'Multiple',
    'All OS'
),
(
    'Email notifications not being sent',
    'Users are not receiving email notifications when bugs are assigned to them.',
    'low',
    'open',
    'low',
    3,
    NULL,
    '1. Create a new bug report\n2. Assign it to a user\n3. Check if email notification is sent',
    'User should receive email notification',
    'No email notification received',
    'Production server',
    'N/A',
    'Linux Server'
);

-- Create a view for bug report summary
CREATE VIEW bug_summary AS
SELECT 
    br.id,
    br.title,
    br.severity,
    br.status,
    br.priority,
    u1.full_name AS reported_by_name,
    u2.full_name AS assigned_to_name,
    br.created_at,
    br.updated_at
FROM bug_reports br
LEFT JOIN users u1 ON br.reported_by = u1.id
LEFT JOIN users u2 ON br.assigned_to = u2.id
ORDER BY br.created_at DESC;

-- Display setup completion message
SELECT 'Database setup completed successfully!' AS message;

