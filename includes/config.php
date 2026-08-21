<?php
// /includes/config.php

// Prevent direct access
defined('BASEPATH') or exit('No direct script access allowed');

// Check if constants are already defined
if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', 'yaaf_prep');
}
if (!defined('DB_USER')) {
    define('DB_USER', 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', '');
}
if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/yaaf-prep/');
}
if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'YAAF-Prep');
}

// AI Configuration
if (!defined('USE_LOCAL_AI')) {
    define('USE_LOCAL_AI', true);
}
if (!defined('AI_MODEL_PATH')) {
    define('AI_MODEL_PATH', BASE_URL . 'ai-models/');
}

// Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Timezone
date_default_timezone_set('UTC');

// Error Reporting (for development)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>