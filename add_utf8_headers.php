<?php
// Скрипт для добавления UTF-8 заголовков во все PHP файлы

function addUtf8Header($filePath) {
    $content = file_get_contents($filePath);

    // Проверяем, есть ли уже заголовок
    if (strpos($content, "header('Content-Type: text/html; charset=utf-8');") !== false) {
        return false; // Уже есть
    }

    // Ищем открывающий PHP тег
    $phpTagPos = strpos($content, '<?php');
    if ($phpTagPos === false) {
        return false; // Нет PHP кода
    }

    // Находим позицию после <?php
    $insertPos = $phpTagPos + 5;

    // Проверяем, есть ли уже другие заголовки
    $headerPos = strpos($content, 'header(', $insertPos);
    if ($headerPos !== false && $headerPos < $insertPos + 100) {
        // Вставляем после существующих заголовков
        $insertPos = strpos($content, "\n", $headerPos) + 1;
    } else {
        // Вставляем сразу после <?php
        $insertPos += 1; // После пробела или новой строки
    }

    // Добавляем заголовок
    $newContent = substr_replace($content, "\nheader('Content-Type: text/html; charset=utf-8');\n", $insertPos, 0);

    file_put_contents($filePath, $newContent);
    return true;
}

function processDirectory($dir) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    $count = 0;

    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $filePath = $file->getPathname();
            // Пропускаем api файлы, если они возвращают JSON
            if (strpos($filePath, '/api/') !== false) {
                continue;
            }
            if (addUtf8Header($filePath)) {
                echo "Добавлен UTF-8 заголовок в: $filePath\n";
                $count++;
            }
        }
    }

    echo "Обработано файлов: $count\n";
}

// Запускаем для текущей директории
processDirectory(__DIR__);
?>