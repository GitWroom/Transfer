# Verification Checklist - PR #40 Changes & System Functionality

## Pre-Deployment Verification

### 1. Migration Files Present ✓
- [x] `/migrations/fix_database_schema.php` exists
- [x] Migration is idempotent (can run multiple times safely)
- [x] Migration adds missing columns (application_number, order_amount, payment_status, is_active)
- [x] Migration renames fields (license_expiry → license_expiry_date, seats → passenger_seats)
- [x] Migration adds performance indexes

### 2. Docker Configuration ✓
- [x] `/docker/entrypoint.sh` created to auto-run migrations
- [x] Dockerfile updated to use entrypoint script
- [x] docker-compose.yml properly configured with environment variables
- [x] Health checks configured for database readiness

## Post-Deployment Verification

### 3. Database Schema Applied
Run these commands in the database to verify:

```sql
-- Check applications table has new columns
SHOW COLUMNS FROM applications LIKE 'application_number';
SHOW COLUMNS FROM applications LIKE 'order_amount';
SHOW COLUMNS FROM applications LIKE 'payment_status';
SHOW COLUMNS FROM applications LIKE 'is_active';

-- Check drivers table has email and renamed column
SHOW COLUMNS FROM drivers LIKE 'email';
SHOW COLUMNS FROM drivers LIKE 'license_expiry_date';

-- Check vehicles table has passenger_seats
SHOW COLUMNS FROM vehicles LIKE 'passenger_seats';

-- Check indexes exist
SHOW INDEXES FROM applications WHERE Key_name LIKE 'idx_%';
SHOW INDEXES FROM drivers WHERE Key_name LIKE 'idx_%';
SHOW INDEXES FROM vehicles WHERE Key_name LIKE 'idx_%';
```

### 4. CRUD Operations Testing

#### Applications
- [ ] Create new application via UI modal
- [ ] View applications list (verify correct columns displayed)
- [ ] Edit existing application
- [ ] Check activity log shows "Создана заявка" entry
- [ ] Verify data persists after page refresh

#### Drivers
- [ ] Create new driver via UI modal
- [ ] View drivers list (verify license_expiry_date shows correctly)
- [ ] Edit driver (verify email field exists)
- [ ] Check activity log shows "Создан водитель" entry
- [ ] Verify data persists after page refresh

#### Vehicles
- [ ] Create new vehicle via UI modal
- [ ] View vehicles list (verify passenger_seats shows correctly)
- [ ] Edit vehicle
- [ ] Check activity log shows "Создан автомобиль" entry
- [ ] Verify data persists after page refresh

#### Companies
- [ ] Create new company
- [ ] View companies list
- [ ] Edit company
- [ ] Check activity log shows company actions
- [ ] Verify data persists

#### Users
- [ ] Create new user (admin only)
- [ ] View users list
- [ ] Edit user
- [ ] Check activity log shows user actions
- [ ] Verify data persists

#### Billing
- [ ] View billing page
- [ ] Verify order_amount displays correctly
- [ ] Verify payment_status shows correctly
- [ ] Create invoice/payment record
- [ ] Check data persists

### 5. KPI Dashboard Verification

Navigate to `/index.php` and verify:

- [ ] KPI "ВСЕГО ЗАЯВОК" shows actual count from database
- [ ] KPI "НОВЫХ" shows count of applications with status='new'
- [ ] KPI "В ПУТИ" shows count of applications with status='in_progress' or 'inwork'
- [ ] KPI "ЗАВЕРШЕНО" shows count of applications with status='completed'
- [ ] KPIs update when new application is created
- [ ] No hardcoded values (0, 245, etc.) remain static

**API Test:**
```bash
curl -X GET http://localhost:8080/api/kpi.php \
  -H "Cookie: PHPSESSID=<your-session-id>" \
  | jq .
```

Expected response:
```json
{
  "success": true,
  "applications": {
    "total": <number>,
    "new": <number>,
    "in_progress": <number>,
    "completed": <number>,
    "cancelled": <number>
  },
  "drivers": {...},
  "vehicles": {...},
  "revenue": {...},
  "today": {...}
}
```

### 6. Right Sidebar Verification

Open any page as admin/manager and verify:

#### Activity History
- [ ] Right sidebar visible
- [ ] Activity history section loads
- [ ] Shows recent activities from `activity_log` table
- [ ] Activities show user name, action, entity type, time ago
- [ ] New activities appear after CRUD operations
- [ ] No placeholder "Создана новая заявка №245" remains

**API Test:**
```bash
curl -X GET http://localhost:8080/api/activities.php?recent=1&limit=10 \
  -H "Cookie: PHPSESSID=<your-session-id>" \
  | jq .
```

#### Notifications
- [ ] Notifications section loads
- [ ] Shows actual notifications from `notifications` table
- [ ] Displays message and time_ago
- [ ] Unread notifications highlighted
- [ ] "Mark as read" button works
- [ ] No hardcoded "Новая заявка от клиента" remains

**API Test:**
```bash
curl -X GET http://localhost:8080/api/notifications.php \
  -H "Cookie: PHPSESSID=<your-session-id>" \
  | jq .
```

### 7. Data Consistency Checks

```sql
-- Verify application_number is synced with app_number
SELECT COUNT(*) FROM applications 
WHERE app_number IS NOT NULL 
  AND (application_number IS NULL OR application_number = '');
-- Expected: 0

-- Verify order_amount is set from customer_cost where applicable
SELECT COUNT(*) FROM applications 
WHERE customer_cost > 0 
  AND order_amount = 0;
-- Expected: 0

-- Verify drivers table uses license_expiry_date
SELECT COUNT(*) FROM drivers 
WHERE license_expiry_date IS NULL 
  AND license_expiry IS NOT NULL;
-- Expected: 0 (old column should be removed/renamed)
```

### 8. Table Display Verification

Navigate to each entity list page and verify correct columns shown:

#### Applications Table
- [ ] Дата (trip_date)
- [ ] От куда (point_a_address or pickup_address fallback)
- [ ] Куда (point_b_address or dropoff_address fallback)
- [ ] Пассажир (customer_name or passenger_name fallback)
- [ ] Телефон (customer_phone or phone fallback)
- [ ] Водитель (driver_name from JOIN)
- [ ] Машина (vehicle_name from JOIN)
- [ ] Статус

#### Drivers Table
- [ ] ФИО (full_name)
- [ ] Телефон (phone)
- [ ] Email (email)
- [ ] Номер ВУ (license_number)
- [ ] Срок действия ВУ (license_expiry_date)
- [ ] Статус

#### Vehicles Table
- [ ] Марка (brand)
- [ ] Модель (model)
- [ ] Гос. номер (license_plate)
- [ ] Год (year)
- [ ] Мест (passenger_seats)
- [ ] Статус

## Deployment Instructions

### Initial Deployment with Docker Compose

1. **Clone repository**
   ```bash
   git clone https://github.com/wrooooom/TRANSFER.git
   cd TRANSFER
   ```

2. **Set up environment**
   ```bash
   cp .env.local .env
   # Edit .env if needed (defaults work with docker-compose)
   ```

3. **Start containers**
   ```bash
   docker-compose up -d
   ```
   
   The entrypoint script will automatically:
   - Wait for database to be ready
   - Create all tables via `init_database.php`
   - Run migration `fix_database_schema.php`
   - Create admin user if needed

4. **Verify deployment**
   ```bash
   # Check container status
   docker-compose ps
   
   # Check logs
   docker-compose logs web
   
   # Check database
   docker-compose exec db mysql -u crm_user -pcrm_password crm_proftransfer \
     -e "SHOW TABLES;"
   ```

5. **Access application**
   - Web UI: http://localhost:8080
   - phpMyAdmin: http://localhost:8081
   - Default credentials: admin / admin (change immediately!)

### Updating Existing Deployment

1. **Pull latest changes**
   ```bash
   git pull origin main
   ```

2. **Rebuild and restart**
   ```bash
   docker-compose down
   docker-compose up -d --build
   ```
   
   Migration will run automatically on startup (idempotent).

3. **Manual migration (if needed)**
   ```bash
   docker-compose exec web php /var/www/html/migrations/fix_database_schema.php
   ```

### Manual Verification

```bash
# Enter container
docker-compose exec web bash

# Run migration manually
php migrations/fix_database_schema.php

# Check tables
php check_tables.php

# Exit
exit
```

## Smoke Tests

Quick end-to-end tests to verify everything works:

```bash
# 1. Create application
curl -X POST http://localhost:8080/api/applications.php \
  -H "Content-Type: application/json" \
  -H "Cookie: PHPSESSID=<session>" \
  -d '{
    "point_a_address": "Москва",
    "point_b_address": "Санкт-Петербург",
    "trip_date": "2026-01-25 10:00:00",
    "customer_name": "Тест Тестов",
    "customer_phone": "+79991234567"
  }'

# 2. List applications
curl -X GET http://localhost:8080/api/applications.php?list=1 \
  -H "Cookie: PHPSESSID=<session>"

# 3. Get KPIs
curl -X GET http://localhost:8080/api/kpi.php \
  -H "Cookie: PHPSESSID=<session>"

# 4. Get activities
curl -X GET http://localhost:8080/api/activities.php?recent=1 \
  -H "Cookie: PHPSESSID=<session>"

# 5. Get notifications
curl -X GET http://localhost:8080/api/notifications.php \
  -H "Cookie: PHPSESSID=<session>"
```

## Known Issues / Notes

- If migration fails with "column already exists", this is expected (idempotent behavior)
- First startup takes ~30 seconds for database to be ready
- Activity log requires user session - ensure logged in when testing
- Notifications table needs seed data initially (will be empty on fresh install)

## Success Criteria

✓ All database tables exist with correct schema
✓ All CRUD operations work (create, read, update for applications/drivers/vehicles/users/companies)
✓ KPIs show real data from database
✓ Right sidebar shows real activities from activity_log table
✓ Right sidebar shows real notifications from notifications table
✓ Activity logging works for all CRUD operations
✓ Table displays show correct column mappings
✓ No hardcoded/placeholder data remains
✓ Docker deployment is fully automated (no manual steps required)

---

**Date:** 2026-01-22
**PR:** #40 Changes Verification
**Status:** Ready for Testing

## CRUD/UI & Live DB Integration Verification (Current PR)

### API Endpoints - Complete CRUD Support

#### Applications API (/api/applications.php)
- [ ] **GET** list: `curl http://localhost:8080/api/applications.php?list=1`
- [ ] **POST** create: Creates application with activity log entry
- [ ] **PUT** update: Updates application fields (order_amount, payment_status, etc.)
- [ ] **DELETE** soft delete: Sets is_active = 0
- [ ] Activity log records: action='create'/'update'/'delete', entity_type='application'

#### Drivers API (/api/drivers.php)
- [ ] **GET** list: Returns drivers with email, license_expiry_date, status
- [ ] **POST** create: Creates driver with email field
- [ ] **PUT** update: Updates driver information
- [ ] **DELETE** soft delete: Sets status = 'deleted'
- [ ] Activity log records all operations

#### Vehicles API (/api/vehicles.php)
- [ ] **GET** list: Returns vehicles with passenger_seats, status
- [ ] **POST** create: Creates vehicle with correct fields
- [ ] **PUT** update: Updates vehicle data
- [ ] **DELETE** soft delete: Sets status = 'deleted'
- [ ] Activity log records all operations

#### Users API (/api/users.php)
- [ ] **GET** list: Returns users with username, email, password_hash
- [ ] **POST** create: Creates user with proper password hashing
- [ ] **PUT** update: Updates user fields
- [ ] **DELETE** soft delete: Sets is_active = 0
- [ ] Activity log integration working

#### Companies API (/api/companies.php)
- [ ] **GET** list: Returns companies
- [ ] **POST** create: Creates company
- [ ] **PUT** update: Updates company info
- [ ] **DELETE** soft delete: Sets is_active = 0
- [ ] Activity log integration working

### KPI Widgets - Live Database Data

#### Dashboard (index.php)
- [ ] Loads KPI from `/api/kpi.php` via AJAX
- [ ] "ВСЕГО ЗАЯВОК" displays applications.total from DB
- [ ] "НОВЫХ" displays applications.new count
- [ ] "В ПУТИ" displays applications.in_progress count
- [ ] "ЗАВЕРШЕНО" displays applications.completed count
- [ ] No static/hardcoded numbers

#### Applications Page (applications.php)
- [ ] KPIs calculated from fetched data
- [ ] Total count matches API response
- [ ] Status breakdown accurate
- [ ] Updates when data changes

#### Drivers Page (drivers.php)
- [ ] Total drivers from DB
- [ ] Active count from status='active'
- [ ] Average rating calculated
- [ ] Inactive count from DB

#### Vehicles Page (vehicles.php)
- [ ] Total vehicles from DB
- [ ] Available count from status
- [ ] In-use count accurate
- [ ] Maintenance count from DB

#### Billing Page (billing.php)
- [ ] Total amount from SUM(order_amount)
- [ ] Paid amount where payment_status='paid'
- [ ] Pending amount where payment_status='pending'
- [ ] Average calculated from DB
- [ ] Invoice list from applications table

### Sidebar - Live Activity & Notifications

#### Activity Log (Right Sidebar)
- [ ] Loads from `/api/activities.php?recent=1`
- [ ] Shows last 20 activities from activity_log table
- [ ] Displays: user_name, description, time_ago
- [ ] Auto-refreshes every 30 seconds
- [ ] Renders entity_type icons correctly
- [ ] Shows real database entries, not localStorage

#### Notifications (Right Sidebar)
- [ ] Loads from `/api/notifications.php`
- [ ] Shows unread notifications from DB
- [ ] "Mark as read" button works (POST with action=markRead)
- [ ] Updates notification.is_read in database
- [ ] Auto-refreshes every 60 seconds
- [ ] Shows time_ago for each notification

### Legacy Files Cleanup
- [ ] `/api/applications_old.php` removed (verified)
- [ ] No references to `save_application.php` in code
- [ ] No broken links or 404 errors
- [ ] Git history shows files deleted

### Database Migration Safety
- [ ] `SKIP_INIT_DB=1` present in environment
- [ ] Migration runs without dropping tables
- [ ] Can run migration multiple times safely
- [ ] Existing data preserved after migration
- [ ] No DROP TABLE statements executed

### Deployment Documentation
- [ ] `DEPLOYMENT.md` created with full instructions
- [ ] Docker compose restart steps documented
- [ ] Migration run procedure explained
- [ ] Environment variables documented
- [ ] Rollback procedure included
- [ ] Troubleshooting section present

### Integration Testing Scenarios

#### Scenario 1: Create Application Flow
1. [ ] Navigate to index.php
2. [ ] Click "Создать заявку" button
3. [ ] Fill form with pickup, dropoff, customer, phone, date
4. [ ] Submit form
5. [ ] Verify success message
6. [ ] Check application appears in table
7. [ ] Verify activity log shows "Создана заявка #X"
8. [ ] Confirm KPI "НОВЫХ" incremented
9. [ ] Check database: `SELECT * FROM applications ORDER BY id DESC LIMIT 1;`
10. [ ] Verify activity_log entry exists

#### Scenario 2: Update Driver Status
1. [ ] Navigate to drivers.php
2. [ ] Edit a driver (if edit UI available)
3. [ ] Change status to 'busy'
4. [ ] Save changes
5. [ ] Verify list shows updated status
6. [ ] Check activity log shows "Обновлен водитель #X"
7. [ ] Confirm KPI counts updated
8. [ ] Database: `SELECT * FROM drivers WHERE id=X;`

#### Scenario 3: KPI Real-Time Update
1. [ ] Open dashboard in browser
2. [ ] Note current KPI values
3. [ ] In another tab, create new application via API:
   ```bash
   curl -X POST http://localhost:8080/api/applications.php \
     -H "Content-Type: application/json" \
     -d '{"point_a_address":"Test A","point_b_address":"Test B","customer_name":"Test","customer_phone":"123"}'
   ```
4. [ ] Refresh dashboard
5. [ ] Verify KPI "ВСЕГО ЗАЯВОК" increased by 1
6. [ ] Verify KPI "НОВЫХ" increased by 1

#### Scenario 4: Activity Log Population
1. [ ] Clear activity_log: `TRUNCATE TABLE activity_log;` (only in test!)
2. [ ] Create 1 application
3. [ ] Create 1 driver
4. [ ] Create 1 vehicle
5. [ ] Check sidebar shows 3 activities
6. [ ] Verify each has correct entity_type
7. [ ] Confirm time_ago displays correctly

### Performance Verification
- [ ] Dashboard loads in < 2 seconds
- [ ] API responses < 500ms
- [ ] No N+1 query problems
- [ ] Database indexes used (EXPLAIN queries)
- [ ] No memory leaks in JS

### Browser Console Check
- [ ] No JavaScript errors
- [ ] Network tab shows successful API calls
- [ ] No 404 or 500 errors
- [ ] AJAX requests return valid JSON

---

**Test Environment**: ________________  
**Tested By**: ________________  
**Date**: ________________  
**Overall Status**: [ ] PASS [ ] FAIL  
**Notes**: ________________________________
