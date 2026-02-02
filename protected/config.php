<?php
header('Content-Type: text/html; charset=utf-8');

/**
 * Protected configuration file
 * Move this file outside of public_html for maximum security
 */

// Database configuration
if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'crm_proftransfer');
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'crm_user');
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASSWORD') ?: 'secure_password');
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

// Application settings
define('APP_DEBUG', true);
define('APP_VERSION', '1.0');

// Session settings
define('SESSION_TIMEOUT', 3600); // 1 hour

// Return database configuration as array (for backward compatibility)
function getDatabaseConfig() {
    return [
        'host' => DB_HOST,
        'database' => DB_NAME,
        'username' => DB_USER,
        'password' => DB_PASS,
        'charset' => DB_CHARSET
    ];
}

// Prevent direct access
if (!defined('PROTECTED_ACCESS')) {
    die('Direct access not permitted');
}
?>
