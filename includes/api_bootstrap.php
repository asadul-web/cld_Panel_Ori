<?php
/**
 * Lightweight API Bootstrap - Database only
 * Used by API endpoints that need ONLY the database connection
 * Does NOT load Smarty, security, themes, encryption, etc.
 */

if (preg_match("/api_bootstrap.php/i", $_SERVER['SCRIPT_NAME'])) {
    Header("Location: /"); die();
}

// Define root path
if (!defined('DOC_ROOT_PATH')) {
    define('DOC_ROOT_PATH', dirname(__FILE__) . '/../');
}

// Suppress display errors for clean JSON output
error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
$__logs_dir = DOC_ROOT_PATH . 'logs';
if (!is_dir($__logs_dir)) { @mkdir($__logs_dir, 0777, true); }
ini_set('error_log', $__logs_dir . '/api_errors.log');

// Load database config and class
require_once DOC_ROOT_PATH . 'includes/db_config.php';
require_once DOC_ROOT_PATH . 'includes/mysql.class.php';

// Initialize database
$db = new mysql_db();
$db->InitDB($DB_host, $DB_user, $DB_pass, $DB_name);
