# Driver Portal Test Data - Quick Start

## One-Line Setup

```bash
./run_driver_portal_test_data.sh
```

## Or with PHP directly

```bash
php init_driver_portal_test_data.php && php verify_driver_portal_test_data.php
```

## Test Driver Login

```
Phone: +79991234567
Password: password123
```

## What Gets Created?

- 1 driver user account
- 1 driver record
- 1 vehicle (Toyota Camry)
- 8 applications (various statuses)
- 4 maintenance records
- 4 driver documents
- 3 SOS alerts
- 5 notifications

## Test Features

✓ Driver login
✓ Application history (new/in-progress/completed/cancelled)
✓ Vehicle assignment
✓ Vehicle maintenance history
✓ Document management (verified/pending)
✓ SOS alerts (open/acknowledged/resolved)
✓ Notifications (info/success/warning/alert)

## Verify Anytime

```bash
php verify_driver_portal_test_data.php
```

## Documentation

- `README_DRIVER_PORTAL_TEST_DATA.md` - Full documentation
- `DRIVER_PORTAL_TEST_DATA_CHECKLIST.md` - Detailed requirements checklist
- `DRIVER_PORTAL_TEST_DATA_SUMMARY.md` - Complete implementation summary

## Notes

- Script is idempotent (safe to run multiple times)
- All data properly linked with foreign keys
- Dates are in 2026 for extended testing
- Password hashed with bcrypt

## Need Help?

Check the main README for detailed information:
```bash
cat README_DRIVER_PORTAL_TEST_DATA.md
```
