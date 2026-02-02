# Расширенная инициализация базы данных CRM

## Обзор

База данных CRM успешно инициализирована с расширенной структурой, включающей все необходимые таблицы и тестовые данные для полноценной работы системы.

## Созданные таблицы

### 1. **companies** - Компании
- **type**: customer (заказчик) / executor (исполнитель)
- **Новые поля**: kpp, legal_address, contact_person
- **Тестовые данные**: 2 компании

### 2. **users** - Пользователи системы
- **Роли**: admin, manager, driver, client
- **Тестовые данные**: 3 пользователя

### 3. **drivers** - Водители
- **Новые поля**: license_category, total_orders
- **Статусы**: free, busy, offline
- **Тестовые данные**: 2 водителя

### 4. **vehicles** - Транспорт/Автомобили
- **Новое поле**: current_driver_id
- **Статусы**: available, in_use, maintenance
- **Тестовые данные**: 2 автомобиля

### 5. **applications** - Заказы/Заявки
- **Новое поле**: total_sum
- **Статусы**: new, assigned, in_progress, completed, cancelled
- **Тестовые данные**: 4 заявки разных статусов

### 6. **passengers** - Пассажиры
- **Связь**: один ко многим с applications
- **Тестовые данные**: 12 пассажиров

### 7. **route_points** - Точки маршрута
- **Новые поля**: latitude, longitude
- **Тестовые данные**: 8 точек маршрута

### 8. **order_files** - Файлы заказов
- **Тестовые данные**: 5 файлов

### 9. **activity_log** - Лог действий
- **Тестовые данные**: 4 записи

## Тестовые данные

### Пользователи для входа:
- **Администратор**: admin@test.com / admin123
- **Менеджер**: manager@test.com / manager123
- **Водитель**: driver@test.com / driver123

### Компании:
- **Заказчик**: ООО "ТрансЛогистик" (ИНН: 1234567890)
- **Исполнитель**: ООО "ПроФерТранс" (ИНН: 9876543210)

### Заявки по статусам:
- APP-2024-001 - new (новая)
- APP-2024-002 - assigned (назначена)
- APP-2024-003 - in_progress (в процессе)
- APP-2024-004 - completed (завершена)

## Скрипты

### Основные скрипты:
- `init_database.php` - Полная инициализация БД с тестовыми данными
- `verify_database.php` - Проверка целостности данных
- `check_database.php` - Проверка структуры таблиц

### Использование:
```bash
# Инициализация БД
php init_database.php

# Проверка данных
php verify_database.php

# Проверка структуры
php check_database.php
```

## Структура связей

### Внешние ключи:
- users.company_id → companies.id
- drivers.user_id → users.id
- drivers.company_id → companies.id
- vehicles.company_id → companies.id
- vehicles.current_driver_id → drivers.id
- applications.customer_company_id → companies.id
- applications.executor_company_id → companies.id
- applications.driver_id → drivers.id
- applications.vehicle_id → vehicles.id
- passengers.application_id → applications.id
- route_points.application_id → applications.id
- order_files.application_id → applications.id
- activity_log.user_id → users.id

### Индексы для оптимизации:
- Все внешние ключи проиндексированы
- Статусы водителей и заявок проиндексированы
- Даты поездок проиндексированы

## Готовность к работе

✅ **Все 9 таблиц созданы** с корректной расширенной структурой
✅ **Все недостающие поля добавлены** согласно техническому заданию
✅ **База заполнена реалистичными тестовыми данными**
✅ **Все внешние ключи работают** корректно
✅ **Система готова к работе** с UI модулями и CRUD API

### Что можно проверить:
1. **SELECT * FROM applications** - заявки со всеми статусами
2. **SELECT * FROM drivers** - водители с рейтингами и количеством заказов
3. **SELECT * FROM vehicles** - автомобили с текущими водителями
4. **JOIN запросы** - связи между таблицами работают

## Совместимость

Структура полностью совместима с:
- ✅ Существующими API endpoints
- ✅ VK-style UI модулями
- ✅ CRUD операциями
- ✅ Системой авторизации
- ✅ Activity log системой

Система готова к полноценной работе!