<?php
/**
 * Bug Report CMS Configuration File
 * Contains database connection settings and application constants
 */

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'bug_report_cms');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application Configuration
define('APP_NAME', 'Bug Report CMS');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/bug-report-cms');

// Security Configuration
define('PASSWORD_MIN_LENGTH', 8);
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds

// Pagination Configuration
define('BUGS_PER_PAGE', 10);

// Bug Report Configuration
define('BUG_SEVERITIES', ['low', 'medium', 'high', 'critical']);
define('BUG_STATUSES', ['open', 'in_progress', 'resolved', 'closed']);
define('BUG_PRIORITIES', ['low', 'medium', 'high']);
define('USER_ROLES', ['admin', 'tester', 'user']);

// Error Reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('UTC');

// Include required files
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/User.php';
require_once __DIR__ . '/../includes/BugReport.php';
require_once __DIR__ . '/../includes/functions.php';
?>

