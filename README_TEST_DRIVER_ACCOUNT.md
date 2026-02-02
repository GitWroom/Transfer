# Test Driver Account - Quick Setup Guide

## What This Is

A set of scripts to create a test driver account for testing the driver portal.

**Account Credentials:**
- Email: `driver@test.com`
- Password: `driver123`

## Quick Setup (3 Steps)

### Step 1: Start Docker
```bash
docker-compose up -d
sleep 40
```

### Step 2: Create Account
```bash
./create_test_driver_account.sh
```

### Step 3: Test Login
- Go to: http://localhost:8080/login.php
- Login with: `driver@test.com` / `driver123`
- Access portal: http://localhost:8080/driver-portal/

## What Gets Created

| Item | Value |
|------|-------|
| User Account | driver@test.com |
| Driver Profile | Test Driver |
| Phone | +7-900-000-0001 |
| Rating | 5.0 |
| Role | driver |

## Files Included

- `create_test_driver_account.sh` - Main script (just run this!)
- `create_test_driver_account.php` - PHP implementation
- `verify_test_driver_account.php` - Verification script
- `CREATE_TEST_DRIVER_README.md` - Detailed documentation
- `QUICKREF_TEST_DRIVER.md` - Quick reference

## Troubleshooting

**Docker not running?**
```bash
docker-compose up -d
```

**Need to initialize database first?**
```bash
docker exec crm-web php /var/www/html/init_system_data.php
```

**Verify account exists:**
```bash
docker exec crm-web php /var/www/html/verify_test_driver_account.php
```

## Documentation

- **Quick Reference**: `QUICKREF_TEST_DRIVER.md`
- **Full Guide**: `CREATE_TEST_DRIVER_README.md`
- **Implementation**: `IMPLEMENTATION_SUMMARY_TEST_DRIVER.md`
- **Task Details**: `TEST_DRIVER_ACCOUNT_TASK.md`

## Technical Details

- Password is hashed using PHP's `password_hash()` (bcrypt)
- Uses existing Database singleton pattern
- Idempotent (safe to run multiple times)
- Includes verification script

---

**Ready to use! Just run:** `./create_test_driver_account.sh`
