<?php

header('Content-Type: text/html; charset=utf-8');
// Скрипт для удаления BOM из PHP файлов

function removeBOM($file) {
    $content = file_get_contents($file);
    if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
        $content = substr($content, 3);
        file_put_contents($file, $content);
        echo "Удален BOM из: $file\n";
        return true;
    }
    return false;
}

function processDirectory($dir) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    $count = 0;
    foreach ($iterator as $file) {
        if ($file->isFile() && pathinfo($file->getFilename(), PATHINFO_EXTENSION) === 'php') {
            if (removeBOM($file->getPathname())) {
                $count++;
            }
        }
    }
    echo "Обработано файлов с BOM: $count\n";
}

processDirectory('.');
?>