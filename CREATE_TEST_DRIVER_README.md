# Create Test Driver Account

This directory contains scripts to create a test driver account with credentials:
- **Email**: `driver@test.com`
- **Password**: `driver123`
- **Username**: `driver`
- **Role**: driver

## Prerequisites

Before creating the test driver account, ensure:

1. ✅ Docker containers are running: `docker-compose up -d`
2. ✅ Database is initialized: Run `init_system_data.php` if needed (to create executor company)
3. ✅ Wait 30-40 seconds for containers to fully start

## Methods to Create Test Driver Account

### Method 1: Using Shell Script (Recommended)

```bash
./create_test_driver_account.sh
```

This will:
- Check if Docker container is running
- Execute the PHP script inside the container
- Display results

### Method 2: Direct PHP Execution

If you have access to PHP CLI:

```bash
php create_test_driver_account.php
```

### Method 3: Using Docker Directly

```bash
docker exec crm-web php /var/www/html/create_test_driver_account.php
```

### Method 4: SQL Execution (Manual)

1. Generate the SQL file with proper password hash:
```bash
php generate_test_driver_sql.php
```

2. Execute the SQL file:
```bash
docker exec -i crm-db mysql -u crm_user -pcrm_password crm_proftransfer < create_test_driver_account.sql
```

### Method 5: Manual SQL (In phpMyAdmin or MySQL CLI)

Connect to the database and run:

```sql
-- Get executor company ID
SET @company_id = (SELECT id FROM companies WHERE is_customer = 0 LIMIT 1);

-- Create user (replace HASH with actual password_hash('driver123', PASSWORD_DEFAULT))
INSERT INTO users (username, email, password, password_hash, full_name, role, company_id, is_active, created_at)
VALUES ('driver', 'driver@test.com', 'HASH', 'HASH', 'Test Driver', 'driver', @company_id, 1, NOW());

-- Get user ID
SET @user_id = LAST_INSERT_ID();

-- Create driver record
INSERT INTO drivers (user_id, company_id, full_name, phone, rating, status, created_at)
VALUES (@user_id, @company_id, 'Test Driver', '+7-900-000-0001', 5.0, 'active', NOW());
```

## Verifying the Account

### Check via PHP Script

```bash
php create_test_driver_account.php
```

The script will detect if the account already exists and show details.

### Check via Database Query

```bash
docker exec -e MYSQL_PWD=crm_password crm-db mysql -u crm_user crm_proftransfer -e \
  "SELECT u.id, u.email, u.username, u.role, d.full_name, d.phone, d.status
   FROM users u LEFT JOIN drivers d ON u.id = d.user_id
   WHERE u.email = 'driver@test.com';"
```

### Check via phpMyAdmin

1. Open phpMyAdmin: http://localhost:8081
2. Login with: `crm_user` / `crm_password`
3. Database: `crm_proftransfer`
4. Check `users` table for `driver@test.com`
5. Check `drivers` table for linked driver record

## Using the Test Driver Account

1. **Open login page**: http://localhost:8080/login.php
2. **Enter credentials**:
   - Email: `driver@test.com`
   - Password: `driver123`
3. **Access driver portal**: http://localhost:8080/driver-portal/

## Troubleshooting

### Docker container not running

```bash
# Start containers
docker-compose up -d

# Wait 30-40 seconds
sleep 40

# Check status
docker ps
```

### No executor company found

The test driver requires an executor company (is_customer=0). Create one:

```bash
docker exec crm-web php /var/www/html/init_system_data.php
```

### Account already exists

The scripts will detect existing accounts and won't create duplicates. You'll see a message like:

```
⚠️  User already exists:
   ID: 5
   Email: driver@test.com
   Username: driver
```

### Password authentication fails

If the password doesn't work, regenerate the hash:

```bash
php generate_test_driver_sql.php
docker exec -i crm-db mysql -u crm_user -pcrm_password crm_proftransfer < create_test_driver_account.sql
```

Or delete and recreate:

```bash
docker exec -e MYSQL_PWD=crm_password crm-db mysql -u crm_user crm_proftransfer -e \
  "DELETE FROM drivers WHERE user_id = (SELECT id FROM users WHERE email = 'driver@test.com');
   DELETE FROM users WHERE email = 'driver@test.com';"

./create_test_driver_account.sh
```

## Script Details

### create_test_driver_account.php
- Main PHP script that creates the test driver account
- Uses PHP's `password_hash()` for secure password hashing
- Checks for existing accounts before creating
- Requires `config.php` to be available

### generate_test_driver_sql.php
- Generates SQL file with proper password hash
- Useful for environments where PHP CLI isn't available
- Creates idempotent SQL that won't fail if account exists

### create_test_driver_account.sql
- Generated SQL file with password hash
- Can be executed manually or via script
- Includes verification queries

### create_test_driver_account.sh
- Shell wrapper that runs PHP script in Docker container
- Checks if container is running first
- Provides user-friendly output

## Security Notes

- **Default Password**: `driver123` - Change in production!
- **Password Hashing**: Uses bcrypt with PHP's `password_hash()`
- **Role-based Access**: Driver role has limited permissions
- **Account Type**: Test account for development/testing only

## Next Steps After Creation

1. ✅ Test login with credentials
2. ✅ Verify driver portal access
3. ✅ Check that driver can view their assigned applications
4. ✅ Test driver status updates
5. ✅ Verify notifications work for the driver

## Additional Resources

- [Driver Portal Documentation](DRIVER_PORTAL_API.md)
- [API Documentation](API.md)
- [System Initialization Guide](DATABASE_INIT_GUIDE.md)
- [Verification Guide](VERIFICATION_GUIDE.md)
