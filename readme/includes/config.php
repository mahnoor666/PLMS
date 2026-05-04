<?php
/**
 * PLMS Configuration File
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'plms_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// System Constants
define('SITE_NAME', 'PLMS - Personal Library Management System');
define('BASE_URL', 'http://localhost/readme/'); // Adjust based on user's local path

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Session Start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
