<?php
// Force fresh users module without redirect loops
header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
header('Clear-Site-Data: "cache"');

define('USERS_NO_REDIRECT', true);
require_once __DIR__ . '/users.php';

// Debug banner to verify correct file is loaded
echo '<div style="position:fixed;bottom:20px;right:20px;z-index:99999;background:#ef4444;color:#fff;padding:10px 14px;border-radius:8px;font-weight:700;">USERS-FORCE LOADED</div>';
