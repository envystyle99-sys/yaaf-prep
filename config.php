<?php
// config.php

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'yaaf_prep');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application Configuration
define('APP_NAME', 'YAAF Prep');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/yaaf-prep'); // Change this in production

// Path Configuration
define('ROOT_PATH', __DIR__);
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('ASSETS_URL', BASE_URL . '/assets');

// Security Configuration
define('ENCRYPTION_KEY', 'your-secure-encryption-key-here'); // Change this!
define('SESSION_NAME', 'YAAP_SESSION');
define('SESSION_LIFETIME', 86400); // 24 hours

// AI Configuration
define('USE_LOCAL_AI', true);
define('AI_MODEL_PATH', ROOT_PATH . '/ml-models/');

// Test Configuration
define('DEFAULT_TIME_LIMIT', 3600); // 1 hour in seconds
define('DEFAULT_QUESTIONS', 20);
define('PASSING_SCORE', 60);

// Email Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('EMAIL_FROM', 'noreply@yaafprep.com');
define('EMAIL_FROM_NAME', 'YAAF Prep');

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Error Reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path' => '/',
        'domain' => '',
        'secure' => false, // Set to true in production with HTTPS
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
    session_start();
}

// Auto-load classes
spl_autoload_register(function ($class) {
    $file = __DIR__ . '/includes/classes/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Global functions
require_once __DIR__ . '/includes/functions.php';
?>