<?php
header('Content-Type: text/html; charset=utf-8');

function checkBOM($filename) {
    $contents = file_get_contents($filename);
    $bom = pack('H*','EFBBBF');
    $hasBOM = (substr($contents, 0, 3) === $bom);
    
    echo "Файл: $filename - " . ($hasBOM ? "❌ ЕСТЬ BOM" : "✅ OK") . "<br>";
    
    if ($hasBOM) {
        // Удаляем BOM
        $contents = substr($contents, 3);
        file_put_contents($filename, $contents);
        echo "BOM удален из $filename<br>";
    }
}

function getAllPhpFiles($dir) {
    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
    return $files;
}

$files = getAllPhpFiles('.');
foreach ($files as $file) {
    checkBOM($file);
}
?>