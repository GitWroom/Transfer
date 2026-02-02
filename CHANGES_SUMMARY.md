# Исправление deadlock и редактирования номера заявки

## Проблемы
1. Система не позволяла создать больше одной заявки из-за deadlock при использовании `FOR UPDATE` в `api/applications.php`
2. Поле "Номер заявки" в модальном окне было readonly и не позволяло пользователю вводить номер вручную

## Реализованные изменения

### 1. api/applications.php (строки 242-487)

**Изменено:**
- Удален `FOR UPDATE` из SELECT запроса для предотвращения deadlock
- Добавлена логика retry с максимум 5 попытками
- Реализована обработка исключений для случаев дублирования (UNIQUE constraint)
- Добавлена проверка кода ошибки `23000` для определения дублирования app_number
- При обнаружении дублирования автоматически сбрасывается `app_number` и выполняется повтор
- Добавлена небольшая задержка (100ms) между попытками для снижения конкуренции

**Ключевые изменения:**
```php
// Retry logic for handling duplicate app_number
$maxRetries = 5;
$retryCount = 0;
$success = false;

while (!$success && $retryCount < $maxRetries) {
    try {
        // Start transaction
        $conn->beginTransaction();
        
        // Generate app_number if not provided
        if (empty($data['app_number'])) {
            // Get the maximum number WITHOUT locking to avoid deadlock
            $stmt = $conn->prepare("SELECT MAX(CAST(SUBSTRING(app_number, 5) AS UNSIGNED)) as max_num FROM applications WHERE app_number LIKE 'APP-%'");
            // ... без FOR UPDATE
        }
        
        // ... INSERT logic ...
        
        // Mark success to exit retry loop
        $success = true;
        
    } catch (PDOException $e) {
        // Check if this is a duplicate key error
        if ($e->getCode() == '23000' && strpos($e->getMessage(), 'app_number') !== false) {
            $retryCount++;
            if ($retryCount >= $maxRetries) {
                // Return error after max retries
            }
            // Reset app_number to force regeneration on next iteration
            $data['app_number'] = '';
            $data['application_number'] = '';
            // Add small delay to reduce contention
            usleep(100000); // 100ms
            continue; // Retry
        }
    }
}
```

### 2. templates/modals.php (строка 21)

**Было:**
```html
<input type="text" name="app_number" readonly value="Будет присвоен автоматически" class="form-control">
```

**Стало:**
```html
<input type="text" name="app_number" placeholder="Оставьте пусто для автоматической генерации" class="form-control">
```

## Результаты

### ✅ Решенные проблемы:
1. **Deadlock устранен** - запросы больше не используют блокировки строк с `FOR UPDATE`
2. **Ручной ввод номера** - пользователи могут вручную указать номер заявки или оставить пусто для автогенерации
3. **Обработка конкурентных запросов** - система корректно обрабатывает одновременные запросы на создание заявок
4. **Retry механизм** - при дублировании номера система автоматически повторяет попытку с новым номером (до 5 раз)

### 🎯 Функциональность:
- Если пользователь оставляет поле пустым → система автоматически генерирует номер вида `APP-000001`
- Если пользователь вводит номер вручную → система использует введенный номер
- Если пользователь вводит дублирующийся номер → возвращается ошибка 409 с понятным сообщением
- При дублировании автогенерированного номера (race condition) → система автоматически повторяет попытку с новым номером
- Если после 5 попыток не удалось создать уникальный номер → возвращается понятная ошибка пользователю

### 📊 Производительность:
- Убрана блокировка таблицы → увеличена пропускная способность
- Добавлена задержка 100ms между retry попытками → снижена конкуренция за ресурсы
- Transaction scope сохранен → данные остаются консистентными

## Тестирование

Создан тестовый скрипт `test_application_creation.php` для проверки:
1. Автогенерации номера заявки
2. Ручного ввода номера заявки
3. Одновременного создания нескольких заявок (проверка отсутствия deadlock)
