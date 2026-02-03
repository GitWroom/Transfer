#!/usr/bin/env php
<?php
/**
 * Force Cache Buster - Принудительное обновление версий файлов
 */

echo "🔥 ФОРСИРОВАННОЕ ОБНОВЛЕНИЕ ВЕРСИЙ ФАЙЛОВ...\n\n";

$baseDir = '/var/www/html';
$timestamp = time();
$randomSeed = rand(100000, 999999);

echo "Timestamp: $timestamp\n";
echo "Random: $randomSeed\n\n";

// 1. Обновление header.php
$headerFile = "$baseDir/templates/header.php";
if (file_exists($headerFile)) {
    $content = file_get_contents($headerFile);
    
    // Заменяем time() на конкретный timestamp
    $content = preg_replace(
        '/\?v=<\?php echo time\(\); \?>/',
        "?v=$timestamp$randomSeed",
        $content
    );
    
    file_put_contents($headerFile, $content);
    echo "✅ header.php обновлен\n";
} else {
    echo "❌ header.php не найден\n";
}

// 2. Обновление footer.php
$footerFile = "$baseDir/templates/footer.php";
if (file_exists($footerFile)) {
    $content = file_get_contents($footerFile);
    
    // Заменяем time() на конкретный timestamp
    $content = preg_replace(
        '/\?v=<\?php echo time\(\); \?>/',
        "?v=$timestamp$randomSeed",
        $content
    );
    
    file_put_contents($footerFile, $content);
    echo "✅ footer.php обновлен\n";
} else {
    echo "❌ footer.php не найден\n";
}

// 3. Создание файла с версиями
$versionFile = "$baseDir/version.txt";
file_put_contents($versionFile, "Version: $timestamp$randomSeed\nGenerated: " . date('Y-m-d H:i:s') . "\n");
echo "✅ version.txt создан\n";

// 4. Очистка кэша opcache (если есть)
if (function_exists('opcache_reset')) {
    opcache_reset();
    echo "✅ OPcache очищен\n";
}

echo "\n🎉 ГОТОВО! Новая версия: $timestamp$randomSeed\n";
echo "Откройте: http://localhost:8080/direct-test.php?v=$timestamp$randomSeed\n";
