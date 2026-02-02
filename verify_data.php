<?php
require_once __DIR__ . '/config.php';

try {
    $database = Database::getInstance();
    $conn = $database->getConnection();

    echo "<h2>Проверка данных в базе</h2>\n";
    
    // Проверяем все основные таблицы
    $tables = ['companies', 'users', 'drivers', 'vehicles', 'applications'];
    
    foreach ($tables as $table) {
        $stmt = $conn->query("SELECT COUNT(*) as count FROM $table");
        $count = $stmt->fetchColumn();
        echo "<p><strong>$table:</strong> $count записей</p>\n";
        
        // Показываем несколько примеров
        if ($count > 0) {
            $stmt = $conn->query("SELECT * FROM $table LIMIT 3");
            $rows = $stmt->fetchAll();
            
            echo "<details>\n";
            echo "<summary>Примеры данных из таблицы $table</summary>\n";
            echo "<table border='1' cellpadding='3' style='margin: 10px 0;'>\n";
            
            // Заголовки
            if (!empty($rows)) {
                echo "<tr>\n";
                foreach (array_keys($rows[0]) as $column) {
                    echo "<th>$column</th>\n";
                }
                echo "</tr>\n";
            }
            
            // Данные
            foreach ($rows as $row) {
                echo "<tr>\n";
                foreach ($row as $value) {
                    echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>\n";
                }
                echo "</tr>\n";
            }
            echo "</table>\n";
            echo "</details>\n";
        }
        echo "\n";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Ошибка: " . $e->getMessage() . "</p>\n";
}
?>