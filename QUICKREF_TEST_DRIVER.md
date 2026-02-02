# Quick Reference: Test Driver Account

## Quick Start

```bash
# 1. Ensure Docker is running
docker-compose up -d
sleep 40

# 2. Create the test driver account
./create_test_driver_account.sh

# 3. Login and test
# URL: http://localhost:8080/login.php
# Email: driver@test.com
# Password: driver123
```

## Account Credentials

| Field | Value |
|-------|-------|
| Email | `driver@test.com` |
| Username | `driver` |
| Password | `driver123` |
| Role | `driver` |
| Status | active |

## Files Created

| File | Purpose |
|------|---------|
| `create_test_driver_account.php` | Main PHP script |
| `generate_test_driver_sql.php` | SQL generator |
| `create_test_driver_account.sql` | Generated SQL |
| `create_test_driver_account.sh` | Docker wrapper |
| `CREATE_TEST_DRIVER_README.md` | Full documentation |

## Verification

```bash
# Check if account exists
docker exec -e MYSQL_PWD=crm_password crm-db mysql -u crm_user crm_proftransfer -e \
  "SELECT u.id, u.email, u.role, d.full_name
   FROM users u LEFT JOIN drivers d ON u.id = d.user_id
   WHERE u.email = 'driver@test.com';"
```

## Troubleshooting

**No executor company?**
```bash
docker exec crm-web php /var/www/html/init_system_data.php
```

**Docker not running?**
```bash
docker-compose up -d
```

## Documentation

- **Full Guide**: `CREATE_TEST_DRIVER_README.md`
- **Task Details**: `TEST_DRIVER_ACCOUNT_TASK.md`
- **Implementation**: `IMPLEMENTATION_SUMMARY_TEST_DRIVER.md`
