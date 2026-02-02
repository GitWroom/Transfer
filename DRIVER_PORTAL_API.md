# API для личного кабинета водителя

## Обзор

Создан полный набор API endpoints для работы личного кабинета водителя в системе CRM ProfTransfer. API позволяет водителям управлять своим профилем, просматривать заявки, получать информацию о заработках и взаимодействовать с системой.

## Файлы

### `/api/drivers-portal.php`
Главный файл API для личного кабинета водителя. Содержит все основные endpoints.

### `/api/auth.php` (обновлен)
Добавлен endpoint для входа водителя по телефону и паролю.

### `/init_driver_test_data.php`
Скрипт для создания тестовых данных водителей.

### `/test_driver_api.php`
Скрипт для тестирования всех API endpoints.

## API Endpoints

### 1. Аутентификация и текущий водитель

#### POST /api/auth/driver-login
Вход водителя по телефону + пароль.

**Параметры:**
```json
{
  "phone": "+7 (916) 111-22-33",
  "password": "driver123"
}
```

**Ответ:**
```json
{
  "success": true,
  "user_id": 123,
  "driver_id": 45,
  "message": "Успешный вход водителя",
  "token": "session_id"
}
```

#### GET /api/drivers/me
Возвращает информацию о текущем авторизованном водителе.

**Headers:**
```
Authorization: Bearer session_id
```

**Ответ:**
```json
{
  "success": true,
  "id": 45,
  "user_id": 123,
  "full_name": "Сидоров Алексей Петрович",
  "phone": "+7 (916) 111-22-33",
  "email": "driver@proftransfer.ru",
  "photo": "data:image/jpeg;base64,...",
  "driver_status": "online",
  "rating": 5.0,
  "company_id": 1,
  "created_at": "2024-01-01 10:00:00"
}
```

### 2. Профиль водителя

#### PUT /api/drivers/{id}/profile
Обновление профиля водителя.

**Параметры:**
```json
{
  "first_name": "Алексей",
  "last_name": "Сидоров",
  "middle_name": "Петрович",
  "email": "new.email@proftransfer.ru",
  "phone": "+7 (916) 111-22-33",
  "additional_phone": "+7 (926) 999-88-77"
}
```

#### PUT /api/drivers/{id}/status
Изменение статуса водителя.

**Параметры:**
```json
{
  "driver_status": "online"
}
```

**Возможные статусы:** `online`, `off_duty`, `vacation`, `sick_leave`

#### POST /api/drivers/{id}/photo
Загрузка фото водителя.

**Content-Type:** `multipart/form-data`

**Параметры:**
```
photo: file (до 10MB, только изображения)
```

### 3. Документы водителя

#### GET /api/drivers/{id}/documents
Получение списка документов водителя.

#### POST /api/drivers/{id}/documents
Загрузка нового документа.

**Content-Type:** `multipart/form-data`

**Параметры:**
```
document_type: "license|insurance|medical|passport|other"
file: file (до 10MB)
expiry_date: "2025-12-31"
```

#### GET /api/drivers/{id}/documents/{doc_id}
Скачивание документа (возвращает файл).

#### DELETE /api/drivers/{id}/documents/{doc_id}
Удаление документа (только если не верифицирован).

### 4. Заявки водителя

#### GET /api/drivers/{id}/applications
Получение списка заявок водителя.

**Query параметры:**
```
status: "all|new|in_progress|completed|cancelled"
limit: 50 (макс)
offset: 0
sort_by: "date_desc|date_asc|status"
```

#### GET /api/drivers/{id}/applications/{app_id}
Получение детальной информации о заявке.

### 5. Автомобиль и обслуживание

#### GET /api/drivers/{id}/vehicle
Получение информации об автомобиле водителя.

#### PUT /api/vehicles/{id}/status
Изменение статуса автомобиля.

**Параметры:**
```json
{
  "status": "active"
}
```

**Возможные статусы:** `active`, `repair`, `damaged`

#### GET /api/vehicles/{id}/maintenance
Получение истории обслуживания автомобиля.

**Query параметры:**
```
type: "all|TO|repair|inspection"
limit: 50 (макс)
offset: 0
sort_by: "date_desc|date_asc"
```

#### POST /api/vehicles/{id}/maintenance
Добавление записи об обслуживании.

**Параметры:**
```json
{
  "type": "repair",
  "description": "Замена масла",
  "cost": 1500.00,
  "maintenance_date": "2024-01-15 10:00:00",
  "notes": "Плановая замена"
}
```

### 6. SOS Алерты

#### POST /api/drivers/{id}/alerts
Отправка SOS сигнала.

**Параметры:**
```json
{
  "alert_type": "accident",
  "message": "ДТП на трассе М4",
  "latitude": 55.7558,
  "longitude": 37.6176,
  "application_id": 123
}
```

**Типы алертов:** `accident`, `mechanical_issue`, `evacuation`, `other`

#### GET /api/drivers/{id}/alerts
Получение истории алертов.

**Query параметры:**
```
status: "all|open|acknowledged|resolved"
limit: 50 (макс)
offset: 0
```

### 7. Заработки

#### GET /api/drivers/{id}/earnings
Получение информации о заработках.

**Query параметры:**
```
period: "today|week|month|all"
```

**Ответ:**
```json
{
  "success": true,
  "period": "month",
  "total_earnings": 50000.00,
  "completed_applications": 25,
  "completed_trips": 25,
  "average_per_trip": 2000.00,
  "breakdown": {
    "today": 5000.00,
    "this_week": 15000.00,
    "this_month": 50000.00
  }
}
```

### 8. Уведомления

#### GET /api/drivers/{id}/notifications
Получение уведомлений для водителя.

**Query параметры:**
```
is_read: "0|1"
limit: 50 (макс)
offset: 0
```

#### PUT /api/drivers/{id}/notifications/{notif_id}/read
Отметить уведомление как прочитанное.

## Тестирование

### 1. Инициализация тестовых данных

```bash
php init_driver_test_data.php
```

### 2. Тестирование API

```bash
php test_driver_api.php
```

### 3. Тестовые учетные данные

```
Driver 1: driver1 / driver123 (Phone: +7 (916) 111-22-33)
Driver 2: driver2 / driver123 (Phone: +7 (916) 222-33-44)
Driver 3: driver3 / driver123 (Phone: +7 (916) 333-44-55)
```

## Безопасность

### Аутентификация
- Все endpoints требуют авторизацию
- Водитель может видеть только свои данные
- Проверка роли `driver` в таблице `users`

### Авторизация
- Водитель может изменять только свой профиль
- Водитель может видеть только свои заявки
- Водитель может взаимодействовать только со своими автомобилями

### Валидация файлов
- Максимальный размер: 10MB
- Только изображения для фото водителя
- Проверка MIME-типов файлов
- LONGBLOB хранение для файлов

### Логирование
- Все действия логируются в `activity_log`
- SOS алерты создают уведомления для админов/менеджеров
- Ошибки записываются в лог ошибок PHP

## Структура базы данных

### Таблицы
- `drivers` - информация о водителях
- `driver_documents` - документы водителей
- `driver_alerts` - SOS алерты
- `vehicle_maintenance` - обслуживание автомобилей
- `notifications` - уведомления

### Связи
- `drivers.user_id` → `users.id`
- `driver_documents.driver_id` → `drivers.id`
- `driver_alerts.driver_id` → `drivers.id`
- `vehicle_maintenance.vehicle_id` → `vehicles.id`
- `notifications.user_id` → `users.id`

## Обработка ошибок

API возвращает соответствующие HTTP коды:

- `200` - Успешно
- `201` - Создано
- `400` - Неверные данные
- `401` - Неавторизован
- `403` - Доступ запрещен
- `404` - Не найдено
- `500` - Ошибка сервера

## Особенности реализации

### Сессии
- Используется PHP сессии для аутентификации
- Session ID используется как токен
- Автоматическое сохранение `driver_id` в сессии

### База данных
- PDO с prepared statements
- Транзакции для критических операций
- Автоматическое логирование действий

### Файлы
- LONGBLOB хранение в БД
- Base64 кодирование для изображений
- Валидация типов и размеров файлов

### Уведомления
- Автоматическая отправка SOS уведомлений админам
- Система прочитанных/непрочитанных уведомлений
- Связь с заявками и другими сущностями

## Развитие

### Возможные улучшения
1. JWT токены вместо сессий
2. Push-уведомления
3. Геолокация в реальном времени
4. Чат с диспетчером
5. Мобильное приложение
6. Оффлайн режим

### Интеграции
1. SMS/Gateway уведомления
2. Email уведомления  
3. Telegram бот
4. Внешние навигационные сервисы
5. Платежные системы