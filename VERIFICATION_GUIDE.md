# API/UI Error Fixes and CRUD Operations - Verification Guide

## Overview
This document describes the fixes applied to resolve API/UI errors and ensure CRUD operations work correctly for all entities.

## Changes Made

### 1. Database Schema Updates

**Migration Script**: `/migrations/ensure_schema_columns.php`

This script ensures the following tables and columns exist:

#### Notifications Table
- `id` INT AUTO_INCREMENT PRIMARY KEY
- `user_id` INT NOT NULL
- `type` VARCHAR(50) NOT NULL DEFAULT 'info'
- `title` VARCHAR(255) NOT NULL DEFAULT 'Уведомление'
- `message` TEXT NOT NULL
- `related_type` VARCHAR(50) NULL
- `related_id` INT NULL
- `is_read` TINYINT(1) NOT NULL DEFAULT 0
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- Indexes: user_id, is_read, created_at

#### Companies Table - Added Columns
- `is_customer` TINYINT DEFAULT 0
- `dispatcher_phone` VARCHAR(20) NULL
- `dispatcher_name` VARCHAR(255) NULL
- `city` VARCHAR(100) NULL
- `is_active` TINYINT DEFAULT 1

#### Applications Table - Added Columns
- `is_active` TINYINT DEFAULT 1
- `order_amount` DECIMAL(10,2) DEFAULT 0
- `payment_status` VARCHAR(50) DEFAULT 'pending'

#### Drivers Table - Added Columns
- `email` VARCHAR(255) NULL

### 2. Error Logging Enhancements

**Files Modified**:
- `/api/companies.php`
- `/api/drivers.php`
- `/api/vehicles.php`
- `/api/applications.php`
- `/api/notifications.php`

**Changes**:
- Added detailed error logging to `/tmp/php_errors.log`
- Added stack trace logging for debugging
- Added debug information in JSON responses (only visible when DEBUG=true)

### 3. PHP Configuration

**New File**: `/docker/z-debug.ini`
- Enables error display for debugging
- Routes errors to `/tmp/php_errors.log`
- Configured to load after standard php-config.ini (alphabetically last)

**Modified**: `/docker-compose.yml`
- Added volume mount for z-debug.ini

### 4. API Fixes

#### Companies API (`/api/companies.php`)
- Fixed to handle all required columns (is_customer, dispatcher_phone, dispatcher_name, city)
- Added proper ACL filtering
- Implemented soft delete (is_active = 0)
- Added activity logging

#### Drivers API (`/api/drivers.php`)
- Fixed to handle email column
- Added proper error handling
- Maintained backward compatibility

#### Vehicles API (`/api/vehicles.php`)
- Fixed to handle all vehicle fields
- Added proper error handling
- Maintained backward compatibility

#### Applications API (`/api/applications.php`)
- Fixed to handle order_amount and payment_status
- Added proper error handling
- Maintained backward compatibility

#### Notifications API (`/api/notifications.php`)
- Fixed include paths to use config.php
- Added utils.php for getTimeAgo function
- Enhanced error logging
- Fixed to handle title, related_type, related_id columns

## Deployment Steps

### 1. Pull Latest Changes
```bash
cd /path/to/TRANSFER
git pull
```

### 2. Stop Containers
```bash
docker-compose down
```

### 3. Rebuild and Start Containers
```bash
docker-compose up -d --build
```

### 4. Run Migration Script
```bash
# Access the web container
docker exec -it crm-web bash

# Run the migration
php /var/www/html/migrations/ensure_schema_columns.php

# Or access via browser:
# http://localhost:8080/migrations/ensure_schema_columns.php
```

### 5. Verify Error Log Location
```bash
# Inside the container
docker exec -it crm-web bash
ls -la /tmp/php_errors.log

# Or from host
docker exec crm-web ls -la /tmp/php_errors.log
```

## Verification Checklist

### Companies CRUD Operations

- [ ] **List Companies**
  - URL: `GET /api/companies.php?list=1`
  - Expected: JSON with list of companies
  - Check: is_customer, dispatcher_phone, dispatcher_name, city fields present

- [ ] **Get Single Company**
  - URL: `GET /api/companies.php?id=1`
  - Expected: JSON with company details
  - Check: All fields including new columns

- [ ] **Create Company** (Admin only)
  - URL: `POST /api/companies.php`
  - Body: `{"name": "Test Company", "city": "Moscow", "dispatcher_name": "John Doe", "dispatcher_phone": "+79001234567", "is_customer": 1}`
  - Expected: `{"success": true, "company_id": <id>}`

- [ ] **Update Company** (Admin only)
  - URL: `PUT /api/companies.php?id=<id>`
  - Body: `{"city": "St. Petersburg", "dispatcher_name": "Jane Doe"}`
  - Expected: `{"success": true, "message": "Company updated successfully"}`

- [ ] **Delete Company** (Admin only, soft delete)
  - URL: `DELETE /api/companies.php?id=<id>`
  - Expected: `{"success": true, "message": "Company deleted successfully"}`
  - Verify: is_active = 0 in database

### Drivers CRUD Operations

- [ ] **List Drivers**
  - URL: `GET /api/drivers.php?list=1`
  - Expected: JSON with list of drivers
  - Check: email field present, ACL filtering works

- [ ] **Create Driver**
  - URL: `POST /api/drivers.php`
  - Body: `{"full_name": "Test Driver", "phone": "+79001234567", "license_number": "AB123456", "email": "driver@example.com"}`
  - Expected: `{"success": true, "id": <id>}`

- [ ] **Update Driver**
  - URL: `PUT /api/drivers.php?id=<id>`
  - Body: `{"email": "newemail@example.com", "phone": "+79009999999"}`
  - Expected: `{"success": true, "message": "Водитель обновлен"}`

- [ ] **Delete Driver** (soft delete)
  - URL: `DELETE /api/drivers.php?id=<id>`
  - Expected: `{"success": true, "message": "Водитель удален"}`
  - Verify: status = 'deleted' in database

### Vehicles CRUD Operations

- [ ] **List Vehicles**
  - URL: `GET /api/vehicles.php?list=1`
  - Expected: JSON with list of vehicles
  - Check: ACL filtering works

- [ ] **Create Vehicle**
  - URL: `POST /api/vehicles.php`
  - Body: `{"brand": "Toyota", "model": "Camry", "license_plate": "A123BC", "year": 2023, "passenger_seats": 4}`
  - Expected: `{"success": true, "id": <id>}`

- [ ] **Update Vehicle**
  - URL: `PUT /api/vehicles.php?id=<id>`
  - Body: `{"year": 2024, "passenger_seats": 5}`
  - Expected: `{"success": true, "message": "Автомобиль обновлен"}`

- [ ] **Delete Vehicle** (soft delete)
  - URL: `DELETE /api/vehicles.php?id=<id>`
  - Expected: `{"success": true, "message": "Автомобиль удален"}`
  - Verify: status = 'deleted' in database

### Applications CRUD Operations

- [ ] **List Applications**
  - URL: `GET /api/applications.php?list=1`
  - Expected: JSON with list of applications
  - Check: order_amount, payment_status fields present, ACL filtering works

- [ ] **Create Application**
  - URL: `POST /api/applications.php`
  - Body: `{"point_a_address": "Address A", "point_b_address": "Address B", "trip_date": "2024-01-25 10:00:00", "customer_name": "John Doe", "customer_phone": "+79001234567", "order_amount": 1500.00, "payment_status": "pending"}`
  - Expected: `{"success": true, "id": <id>}`

- [ ] **Update Application**
  - URL: `PUT /api/applications.php?id=<id>`
  - Body: `{"order_amount": 2000.00, "payment_status": "paid"}`
  - Expected: `{"success": true, "message": "Заявка обновлена"}`

- [ ] **Delete Application** (soft delete)
  - URL: `DELETE /api/applications.php?id=<id>`
  - Expected: `{"success": true, "message": "Заявка удалена"}`
  - Verify: is_active = 0 in database

### Notifications Operations

- [ ] **List All Notifications**
  - URL: `GET /api/notifications.php?action=getAll`
  - Expected: `{"success": true, "notifications": [...], "total": <count>, "unread": <count>}`
  - Check: title, related_type, related_id fields present

- [ ] **Get Unread Notifications**
  - URL: `GET /api/notifications.php?action=getUnread`
  - Expected: `{"success": true, "data": [...], "count": <count>}`

- [ ] **Get Unread Count**
  - URL: `GET /api/notifications.php?action=getCount`
  - Expected: `{"success": true, "count": <count>}`

- [ ] **Create Notification** (requires proper permissions)
  - URL: `POST /api/notifications.php`
  - Body: `{"user_id": 1, "type": "info", "title": "Test Notification", "message": "Test message", "related_type": "application", "related_id": 1}`
  - Expected: `{"success": true, "message": "Уведомление создано", "id": <id>}`

- [ ] **Mark as Read**
  - URL: `POST /api/notifications.php`
  - Body: `{"action": "markAsRead", "id": <notification_id>}`
  - Expected: `{"success": true, "message": "Уведомление отмечено как прочитанное"}`

- [ ] **Mark All as Read**
  - URL: `POST /api/notifications.php`
  - Body: `{"action": "markAllAsRead"}`
  - Expected: `{"success": true, "message": "Все уведомления отмечены как прочитанные"}`

- [ ] **Delete Notification**
  - URL: `DELETE /api/notifications.php`
  - Body: `{"id": <notification_id>}`
  - Expected: `{"success": true, "message": "Уведомление удалено"}`

### Login/Session Handling

- [ ] **Login**
  - URL: `POST /api/auth.php` or `/login.php`
  - Body: `{"username": "admin", "password": "admin123"}`
  - Expected: Session created, no 401/500 errors

- [ ] **Check Session**
  - After login, access any API endpoint
  - Expected: No 401 errors for authenticated users

- [ ] **Logout**
  - URL: `/logout.php`
  - Expected: Session destroyed, redirect to login

### UI Operations

- [ ] **Companies List Modal**
  - Open driver/vehicle form
  - Check: Companies dropdown loads without errors
  - Verify: Both customer and executor companies visible

- [ ] **Drivers List**
  - Navigate to drivers page
  - Check: List loads without errors
  - Verify: Email field visible

- [ ] **Vehicles List**
  - Navigate to vehicles page
  - Check: List loads without errors
  - Verify: All fields visible

- [ ] **Applications List**
  - Navigate to applications page
  - Check: List loads without errors
  - Verify: order_amount and payment_status visible

- [ ] **Notifications Sidebar**
  - Check: Notifications sidebar loads
  - Verify: Notifications display with title
  - Test: Mark as read functionality
  - Test: Click notification to navigate to related entity

### Error Logging

- [ ] **Check Error Log**
  - Location: `/tmp/php_errors.log` inside container
  - Command: `docker exec crm-web cat /tmp/php_errors.log`
  - Expected: Errors are logged with timestamps and stack traces

- [ ] **Trigger Test Error**
  - Make invalid API request (e.g., missing required field)
  - Check: Error appears in `/tmp/php_errors.log`
  - Check: JSON response includes debug info

## Troubleshooting

### Migration Issues

If migration script fails:
```bash
# Check if tables exist
docker exec crm-db mysql -u crm_user -pcrm_password crm_proftransfer -e "SHOW TABLES;"

# Check notifications table structure
docker exec crm-db mysql -u crm_user -pcrm_password crm_proftransfer -e "DESCRIBE notifications;"

# Check companies table structure
docker exec crm-db mysql -u crm_user -pcrm_password crm_proftransfer -e "DESCRIBE companies;"
```

### API 500 Errors

1. Check error log: `docker exec crm-web cat /tmp/php_errors.log`
2. Check PHP errors: `docker logs crm-web`
3. Verify database connection: `docker exec crm-web php /var/www/html/check-db-config.php`

### Session/Auth Issues

1. Clear browser cookies
2. Check session configuration in docker/php-config.ini
3. Verify user exists: `docker exec crm-db mysql -u crm_user -pcrm_password crm_proftransfer -e "SELECT * FROM users WHERE username='admin';"`

## Testing with cURL

### Companies API
```bash
# Login first (get session cookie)
curl -c cookies.txt -X POST http://localhost:8080/login.php \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin123"}'

# List companies
curl -b cookies.txt http://localhost:8080/api/companies.php?list=1

# Create company
curl -b cookies.txt -X POST http://localhost:8080/api/companies.php \
  -H "Content-Type: application/json" \
  -d '{"name":"Test Company","city":"Moscow","is_customer":1}'

# Update company
curl -b cookies.txt -X PUT http://localhost:8080/api/companies.php?id=1 \
  -H "Content-Type: application/json" \
  -d '{"city":"St. Petersburg"}'

# Delete company
curl -b cookies.txt -X DELETE http://localhost:8080/api/companies.php?id=1
```

### Notifications API
```bash
# Get all notifications
curl -b cookies.txt http://localhost:8080/api/notifications.php?action=getAll

# Get unread count
curl -b cookies.txt http://localhost:8080/api/notifications.php?action=getCount

# Mark as read
curl -b cookies.txt -X POST http://localhost:8080/api/notifications.php \
  -H "Content-Type: application/json" \
  -d '{"action":"markAsRead","id":1}'
```

## Success Criteria

All checklist items above should be completed without:
- 500 Internal Server Error responses
- 401 Unauthorized errors (for authenticated requests)
- Missing column errors in logs
- JavaScript errors in browser console
- Broken UI modals or forms

## Support

If issues persist after following this guide:
1. Collect error logs from `/tmp/php_errors.log`
2. Collect Docker logs: `docker logs crm-web > web.log`
3. Check database structure
4. Review recent code changes in the PR
