# Task: Create Test Driver Account

## Overview
Create a test driver account for testing the driver portal functionality.

## Requirements

### User Account
- Email: `driver@test.com`
- Username: `driver`
- Password: `driver123` (must be hashed using `password_hash()`)
- Role: `driver`
- Status: active (`is_active = 1`)

### Driver Record
- `user_id`: Linked to the created user
- `full_name`: `Test Driver`
- `phone`: `+7-900-000-0001`
- `rating`: 5.0
- `status`: `active`

## Implementation

### Files Created

1. **`create_test_driver_account.php`** - Main PHP script to create the account
2. **`generate_test_driver_sql.php`** - Generates SQL with proper password hash
3. **`create_test_driver_account.sql`** - SQL file for manual execution
4. **`create_test_driver_account.sh`** - Shell script wrapper for Docker
5. **`CREATE_TEST_DRIVER_README.md`** - Comprehensive documentation

### How It Works

The PHP script:
1. Connects to the database using `config.php` and `Database` singleton
2. Checks if the user already exists (to avoid duplicates)
3. Finds an executor company (`is_customer = 0`) for the driver's company_id
4. Creates the user with password hashed using `password_hash('driver123', PASSWORD_DEFAULT)`
5. Creates the driver record linked to the user
6. Returns credentials and next steps

## Usage

### Quick Start (Docker)

```bash
# Ensure containers are running
docker-compose up -d
sleep 40

# Run the script
./create_test_driver_account.sh
```

### Alternative Methods

See `CREATE_TEST_DRIVER_README.md` for alternative methods including:
- Direct PHP execution
- SQL file execution
- Manual database queries
- phpMyAdmin interface

## Verification

After creation, verify the account works:

1. **Login**: Go to `/login.php` and enter credentials
2. **Access Portal**: Navigate to `/driver-portal/`
3. **Check Data**: Verify driver can see their applications

## Expected Database State

After execution:

```sql
-- users table
id | username | email            | role   | is_active
---|----------|------------------|--------|-----------
X  | driver   | driver@test.com  | driver | 1

-- drivers table
id | user_id | full_name    | phone            | rating | status
---|---------|--------------|------------------|--------|--------
Y  | X       | Test Driver  | +7-900-000-0001  | 5.00   | active
```

## Technical Details

### Password Hashing
The system uses PHP's built-in `password_hash()` function:

```php
$passwordHash = password_hash('driver123', PASSWORD_DEFAULT);
```

This creates a bcrypt hash with the default cost factor (currently 10). The hash is stored in both `password` and `password_hash` columns in the `users` table.

### Company Association
The driver must be associated with an executor company (`is_customer = 0`). The script automatically finds the first executor company. If none exists, you must run `init_system_data.php` first.

### Idempotency
The script checks for existing accounts:
- If user exists, no changes are made
- If driver record missing, it's created for existing user
- Script is safe to run multiple times

## Testing

### Test Login
```bash
# Test that you can authenticate
curl -X POST http://localhost:8080/api/login.php \
  -H "Content-Type: application/json" \
  -d '{"email":"driver@test.com","password":"driver123"}'
```

Expected response: JSON with user data and session info.

### Test Driver Portal Access
```bash
# Access driver portal page
curl http://localhost:8080/driver-portal/
```

Expected: Driver portal interface (redirects to login if not authenticated).

## Security Considerations

- ✅ Password is properly hashed using bcrypt
- ✅ No plaintext passwords in database
- ✅ Role-based access control applies
- ⚠️  This is a test account - change password in production
- ⚠️  Test credentials should not be used in production environments

## Troubleshooting

See `CREATE_TEST_DRIVER_README.md` for detailed troubleshooting:
- Docker container issues
- Database connection problems
- Missing executor company
- Account already exists
- Password authentication failures

## Next Steps After Completion

1. Test login functionality
2. Verify driver portal access
3. Test driver-specific features:
   - View assigned applications
   - Update trip status
   - View notifications
   - Update profile

## Related Files

- `config.php` - Database configuration and table initialization
- `init_system_data.php` - System initialization (creates executor company)
- `create_test_driver.php` - Similar script for different test account
- `login.php` - Login page
- `driver-portal/` - Driver portal pages

## Documentation

- `CREATE_TEST_DRIVER_README.md` - Complete usage guide
- `DRIVER_PORTAL_API.md` - Driver portal API documentation
- `API.md` - General API documentation
- `README.md` - Project documentation

## Status

✅ Files created
✅ Documentation complete
✅ Ready for execution

Execute `./create_test_driver_account.sh` to create the account.
