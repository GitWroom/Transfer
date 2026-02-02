# Driver Portal Test Data Initialization

This directory contains the test data initialization script for the driver portal.

## Script: `init_driver_portal_test_data.php`

Creates comprehensive test data for the driver portal including:

### Test Data Created:

1. **Driver User**
   - Email: driver_test@test.com
   - Phone: +79991234567
   - Password: password123
   - Username: driver_test
   - Role: driver
   - Full Name: Иван Петров

2. **Driver Record**
   - Full Name: Иван Петров
   - Phone: +79991234567
   - Email: driver_test@test.com
   - City: Москва
   - Status: online
   - Rating: 4.85
   - License Number: 66 AB 123456
   - License Expiry: 2026-12-31
   - Medical Check Expiry: 2026-06-30

3. **Vehicle**
   - Brand: Toyota Camry
   - Year: 2022
   - Plate: А001АА77
   - Color: Белый
   - Registration Number: ХХХ 001
   - Registration Expiry: 2027-06-30
   - Insurance Expiry: 2027-03-15
   - Mileage: 45000
   - Status: active
   - Assigned to test driver

4. **8 Applications with different statuses:**
   - APP-2026-001 (new)
   - APP-2026-002 (in_progress)
   - APP-2026-003 (completed)
   - APP-2026-004 (completed)
   - APP-2026-005 (completed)
   - APP-2026-006 (cancelled)
   - APP-2026-007 (completed, old)
   - APP-2026-008 (completed, older)

5. **4 Vehicle Maintenance Records:**
   - TO - replacement of oil and filters, brake check
   - Repair - brake pad replacement
   - Inspection - pre-trip technical check
   - TO - oil replacement

6. **4 Driver Documents:**
   - License (verified)
   - Insurance (verified)
   - Medical certificate (pending verification)
   - Passport (verified)

7. **3 SOS Alerts:**
   - Mechanical issue (open)
   - Accident (resolved)
   - Evacuation needed (acknowledged)

8. **5 Notifications:**
   - New assignment (info)
   - Positive rating (success)
   - Document verification warning (warning)
   - SOS alert received (alert)
   - Thank you message (read)

## Usage

### Running the script:

```bash
php init_driver_portal_test_data.php
```

### Output:

The script will:
1. Check for existing data (idempotent - won't create duplicates)
2. Create missing test data
3. Display all created IDs and summary
4. Show login credentials for the test driver

### Example Output:

```
=== DRIVER PORTAL TEST DATA INITIALIZATION ===

1. Getting/creating executor company...
   - Using existing executor company (ID: 1)

2. Creating test driver user...
   - Created driver user (ID: 5)
     Email: driver_test@test.com
     Phone: +79991234567
     Password: password123

... (more output) ...

=== TEST DATA INITIALIZATION COMPLETE ===

User (водитель):
- Email: driver_test@test.com
- Phone: +79991234567
- Password: password123
- User ID: 5
- Driver ID: 3

Vehicle:
- Brand: Toyota Camry
- Plate: А001АА77
- Vehicle ID: 4

Applications created:
- APP-2026-001 (new)
- APP-2026-002 (in_progress)
...

Для входа в личный кабинет водителя используйте:
- Телефон: +79991234567
- Пароль: password123

=== SUCCESS ===
```

## Test Driver Login

Use these credentials to test the driver portal:
- **Phone:** +79991234567
- **Password:** password123

## Features Tested

This test data covers:
- ✓ Driver login with phone/password
- ✓ Application history (different statuses and dates)
- ✓ Current/active application (in_progress)
- ✓ Vehicle assignment and management
- ✓ Vehicle maintenance history
- ✓ Document management with verification status
- ✓ SOS alerts with different states
- ✓ Notifications of various types
- ✓ Rating system

## Data Relationships

All test data is properly linked:
- User → Driver → Company
- Driver → Vehicle (assigned and current)
- Driver → Applications
- Driver → Documents
- Vehicle → Maintenance Records
- Driver → Alerts
- User → Notifications
- Alerts → Applications (some alerts linked)

## Re-running the Script

The script is idempotent. You can run it multiple times:
- First run: creates all test data
- Subsequent runs: skips existing data, only creates missing items

## Cleanup

To remove test data, you can either:
1. Delete records manually via SQL
2. Drop and recreate the database
3. Use a cleanup script (not provided)

## Prerequisites

- PHP 7.4 or higher
- Database configured in `config.php`
- `config.php` must be included (handles table creation)
- At least one executor company must exist (script creates if needed)
