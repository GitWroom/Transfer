<?php

header('Content-Type: text/html; charset=utf-8');
require_once 'config.php';

try {
    // Проверяем, существует ли пользователь admin
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute(['admin']);
    $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingUser) {
        echo "Пользователь admin уже существует (ID: {$existingUser['id']})\n";

        // Обновляем пароль и is_active
        $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $updateStmt = $pdo->prepare("UPDATE users SET password_hash = ?, password = ?, is_active = 1 WHERE username = ?");
        $updateStmt->execute([$hashedPassword, $hashedPassword, 'admin']);

        echo "Пароль и статус обновлены для пользователя admin\n";
    } else {
        // Создаем пользователя admin
        $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $insertStmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, password, full_name, role, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insertStmt->execute(['admin', 'admin@example.com', $hashedPassword, $hashedPassword, 'Главный администратор', 'admin', 1]);

        echo "Пользователь admin создан успешно\n";
    }

    // Проверяем созданного пользователя
    $checkStmt = $pdo->prepare("SELECT id, username, email, full_name, role, is_active FROM users WHERE username = ?");
    $checkStmt->execute(['admin']);
    $user = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        echo "Проверка пользователя admin:\n";
        echo "- ID: {$user['id']}\n";
        echo "- Username: {$user['username']}\n";
        echo "- Email: {$user['email']}\n";
        echo "- Full Name: {$user['full_name']}\n";
        echo "- Role: {$user['role']}\n";
        echo "- Is Active: {$user['is_active']}\n";

        // Проверяем пароль
        $passwordValid = password_verify('admin123', $user['password'] ?? '');
        echo "- Пароль 'admin123' корректный: " . ($passwordValid ? 'Да' : 'Нет') . "\n";
    }

} catch (PDOException $e) {
    echo "Ошибка: " . $e->getMessage() . "\n";
    exit(1);
}

exit(0);
?>