<?php
// Принудительная очистка кэша
header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// Перенаправление с параметром анти-кэша
$timestamp = time() . rand(1000, 9999);
header("Location: /index.php?nocache=" . $timestamp);
exit;
