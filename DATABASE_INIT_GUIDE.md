# Database Initialization Fix - Complete Guide

## Problem

Tables in the database were not being created because `/docker-entrypoint-initdb.d/` was empty. The database container had no initialization script to create tables and insert test data.

## Solution

### Files Changed

1. **`init.sql`** (NEW) - Complete database schema with test data
2. **`docker-compose.yml`** - Added volume mount for init.sql and updated MYSQL_ROOT_PASSWORD
3. **`.gitignore`** - Updated to allow init.sql to be committed
4. **`test_db_init.sh`** (NEW) - Test script to verify database initialization

### What was done

#### 1. Created `init.sql`

A comprehensive SQL initialization script containing:

- **Database Schema**: All 11 required tables
  - companies
  - users
  - drivers
  - vehicles
  - applications
  - invoices
  - activity_log
  - application_passengers
  - application_files
  - application_routes
  - vehicle_photos
  - notifications

- **Test Data**:
  - 3 companies (1 transport company + 2 clients)
  - 3 users (admin, manager, driver)
  - 3 drivers (Иван Петров, Сергей Сидоров, Алексей Иванов)
  - 3 vehicles (Toyota Camry, Mercedes E-Class, BMW X5)

#### 2. Updated `docker-compose.yml`

- Added volume mount: `./init.sql:/docker-entrypoint-initdb.d/init.sql`
- Changed `MYSQL_ROOT_PASSWORD` from `root_password` to `root` (as per problem statement)
- Updated both `db` and `phpmyadmin` services

#### 3. Updated `.gitignore`

Added exception to allow `init.sql` to be committed:
```gitignore
# Database dumps (if you keep them locally)
*.sql
*.sql.gz
# But keep the init script
!init.sql
```

## How to Use

### Fresh Installation

```bash
# 1. Clone the repository
git clone <repository-url>
cd TRANSFER

# 2. Start containers
docker-compose up -d

# 3. Wait for initialization (30-40 seconds)
sleep 40

# 4. Verify database
./test_db_init.sh
```

### Reinitialize Database (CAUTION: Deletes all data!)

```bash
# 1. Stop and remove containers with volumes
docker-compose down -v

# 2. Start fresh
docker-compose up -d

# 3. Wait for initialization
sleep 40

# 4. Verify
./test_db_init.sh
```

## Verification

### Manual Verification

```bash
# Check if init.sql is mounted
docker exec crm-db ls -la /docker-entrypoint-initdb.d/

# Show all tables
docker exec crm-db mysql -u root -proot crm_proftransfer -e "SHOW TABLES;"

# View drivers
docker exec crm-db mysql -u root -proot crm_proftransfer -e "SELECT * FROM drivers;"

# View vehicles
docker exec crm-db mysql -u root -proot crm_proftransfer -e "SELECT * FROM vehicles;"
```

### API Testing

```bash
# Test drivers API
curl http://localhost:8080/api/drivers.php?list=1 -s | python3 -m json.tool

# Test companies API
curl http://localhost:8080/api/companies.php?list=1 -s | python3 -m json.tool

# Test vehicles API
curl http://localhost:8080/api/vehicles.php?list=1 -s | python3 -m json.tool
```

### Browser Testing

Open in browser:
- Main application: http://localhost:8080/index.php
- phpMyAdmin: http://localhost:8081/

## Expected Results

✅ **init.sql is present** at `/docker-entrypoint-initdb.d/init.sql` in the container
✅ **11 tables created** in `crm_proftransfer` database
✅ **Test data loaded**:
   - 3 companies
   - 3 users
   - 3 drivers
   - 3 vehicles
✅ **API endpoints return JSON data**
✅ **Browser displays data** in tables

## Troubleshooting

### Tables not created

**Symptom**: `SHOW TABLES;` returns empty
**Cause**: Database volume already existed before adding init.sql
**Solution**: Run `docker-compose down -v` to delete volumes, then `docker-compose up -d`

### init.sql not found in container

**Symptom**: `ls /docker-entrypoint-initdb.d/` is empty
**Cause**: Volume mount not working or file not committed
**Solution**: 
1. Check if `init.sql` exists in project root
2. Verify docker-compose.yml has the volume mount
3. Restart containers: `docker-compose restart db`

### Wrong root password

**Symptom**: Cannot connect with root/root
**Cause**: Old volume with different password
**Solution**: Run `docker-compose down -v` and recreate

## Technical Details

### MySQL Init Process

MySQL container runs all `.sql` files in `/docker-entrypoint-initdb.d/` **only on first startup** (when the data directory is empty). That's why you need to use `docker-compose down -v` to reinitialize.

### Schema Details

The init.sql schema matches the one defined in `config.php` and includes:
- UTF-8 encoding (utf8mb4)
- Foreign key constraints
- Auto-increment IDs
- Timestamps for created_at/updated_at
- All required columns for the application

### Test Data

Test data includes realistic Russian names, phone numbers, and vehicle plates to match the application's locale (Moscow, Saint Petersburg).

## Notes

- The `config.php` file still contains table creation logic for backward compatibility
- The init.sql approach is cleaner for Docker-based deployments
- Both methods create the same schema
- Test data is minimal but sufficient for development/testing
