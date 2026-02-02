# Исправления критических ошибок БД и PHP-скриптов

## Проблемы и решения

### 1. Несоответствие полей в таблице applications

**Проблема:** 
- `save_application.php` использовал поле `application_number`, но в БД было поле `app_number`
- Отсутствовали поля для биллинга: `order_amount`, `payment_status`, `is_active`

**Решение:**
- Добавлено поле `application_number` как дополнительное поле (синхронизируется с `app_number`)
- Добавлены поля `order_amount`, `payment_status`, `is_active` в таблицу applications
- Обновлен `save_application.php` для использования корректных полей
- Добавлены фоллбэки в коде: `app_number` используется если `application_number` отсутствует

### 2. Несоответствие полей в таблице drivers

**Проблема:**
- `add-driver.php` использовал поле `license_expiry`, но в `create_all_tables.php` было `license_expiry_date`
- Отсутствовало поле `email` в некоторых версиях схемы

**Решение:**
- Стандартизировано имя поля на `license_expiry_date` во всех файлах
- Добавлено поле `email` в таблицу drivers
- Обновлены файлы `add-driver.php` и `edit-driver.php`
- В миграции добавлено автоматическое переименование поля

### 3. Несоответствие полей в таблице vehicles

**Проблема:**
- Разные версии схемы использовали `seats` vs `passenger_seats`
- Отсутствовало значение по умолчанию для количества мест

**Решение:**
- Стандартизировано на `passenger_seats` с DEFAULT 4
- Обновлена таблица vehicles во всех файлах схемы
- API использует фоллбэк для обратной совместимости

### 4. Отсутствие индексов для производительности

**Проблема:**
- Медленные запросы из-за отсутствия индексов на часто используемых полях

**Решение:**
- Добавлены индексы на поля:
  - `applications.trip_date`
  - `applications.status`
  - `applications.payment_status`
  - `drivers.status`
  - `vehicles.status`

## Файлы изменены

### PHP-скрипты
1. `/save_application.php` - исправлены поля БД
2. `/add-driver.php` - исправлены поля БД
3. `/edit-driver.php` - исправлены поля БД
4. `/billing.php` - добавлены фоллбэки для полей

### Схемы БД
1. `/create_all_tables.php` - обновлена схема всех таблиц
2. `/setup_database.php` - обновлена схема всех таблиц

### Миграции
1. `/migrations/fix_database_schema.php` - новая миграция для исправления существующих БД

### Документация
1. `/DOCKER_ASTRA_LINUX.md` - полная инструкция по работе с Docker в Astra Linux

## Применение исправлений

### Для новых установок

Просто запустите:
```bash
php create_all_tables.php
```

### Для существующих БД

Запустите миграцию:
```bash
php migrations/fix_database_schema.php
```

Миграция:
- Добавит отсутствующие поля
- Переименует несоответствующие поля
- Синхронизирует данные между дублирующимися полями
- Добавит индексы для производительности
- Безопасна для повторного запуска

### С использованием Docker

```bash
# Запустить миграцию в контейнере
docker-compose exec web php migrations/fix_database_schema.php

# Или при первой установке
docker-compose exec web php create_all_tables.php
```

## Обратная совместимость

Все изменения обратно совместимы:

1. **Поля с фоллбэками**: Код проверяет оба варианта имен полей
   ```php
   $invoice['application_number'] ?? $invoice['app_number']
   $driver['license_expiry_date'] ?? $driver['license_expiry']
   ```

2. **Дублирующиеся поля**: `application_number` и `app_number` синхронизируются
   ```sql
   UPDATE applications SET application_number = app_number 
   WHERE application_number IS NULL
   ```

3. **Значения по умолчанию**: Все новые поля имеют дефолтные значения

## Проверка после применения

```bash
# Проверить структуру таблицы applications
SHOW COLUMNS FROM applications;

# Проверить структуру таблицы drivers  
SHOW COLUMNS FROM drivers;

# Проверить структуру таблицы vehicles
SHOW COLUMNS FROM vehicles;

# Проверить индексы
SHOW INDEX FROM applications;
SHOW INDEX FROM drivers;
SHOW INDEX FROM vehicles;
```

## Известные проблемы (решены)

- ✅ Поле application_number vs app_number
- ✅ Поле license_expiry vs license_expiry_date
- ✅ Поле seats vs passenger_seats
- ✅ Отсутствие полей для биллинга
- ✅ Отсутствие email у водителей
- ✅ Отсутствие индексов

## Следующие шаги

1. Запустить код-ревью для проверки изменений
2. Запустить CodeQL для проверки безопасности
3. Протестировать создание/редактирование всех сущностей
4. Проверить отображение данных во всех разделах
