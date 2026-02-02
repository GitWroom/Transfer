#!/bin/bash
# Verification script for Drivers Module Implementation

echo "=================================================="
echo "DRIVERS MODULE VERIFICATION"
echo "=================================================="
echo ""

# Check if files exist
echo "1. Checking if all required files exist..."
echo ""

FILES=(
    "migrations/add_driver_fields.php"
    "templates/modals.php"
    "api/drivers.php"
    "drivers.php"
    "css/modals.css"
    "DRIVERS_MODULE_IMPLEMENTATION.md"
)

for file in "${FILES[@]}"; do
    if [ -f "/home/runner/work/TRANSFER/TRANSFER/$file" ]; then
        echo "  ✓ $file exists"
    else
        echo "  ✗ $file MISSING"
    fi
done

echo ""
echo "2. Checking modal form..."
echo ""

# Check if modal-create-driver exists in modals.php
if grep -q "modal-create-driver" /home/runner/work/TRANSFER/TRANSFER/templates/modals.php; then
    echo "  ✓ modal-create-driver found in modals.php"
else
    echo "  ✗ modal-create-driver NOT found in modals.php"
fi

# Check for key form fields
FIELDS=(
    "first_name"
    "last_name"
    "middle_name"
    "phone"
    "additional_phone"
    "email"
    "city"
    "region"
    "address"
    "passport_series_number"
    "passport_issued_by"
    "passport_issue_date"
    "license_categories"
    "license_number"
    "license_expiry_date"
    "medical_check_expiry_date"
    "idrivver_login"
    "idrivver_password"
    "external_id"
    "schedule"
    "comments"
    "company_id"
    "status"
)

echo ""
echo "3. Checking form fields in modal..."
echo ""

MISSING_FIELDS=0
for field in "${FIELDS[@]}"; do
    if grep -q "name=\"$field" /home/runner/work/TRANSFER/TRANSFER/templates/modals.php; then
        echo "  ✓ Field '$field' found"
    else
        echo "  ✗ Field '$field' MISSING"
        MISSING_FIELDS=$((MISSING_FIELDS + 1))
    fi
done

echo ""
echo "4. Checking API endpoints..."
echo ""

# Check if API has all methods
if grep -q "GET список" /home/runner/work/TRANSFER/TRANSFER/api/drivers.php; then
    echo "  ✓ GET list endpoint exists"
else
    echo "  ✗ GET list endpoint MISSING"
fi

if grep -q "GET одного водителя" /home/runner/work/TRANSFER/TRANSFER/api/drivers.php; then
    echo "  ✓ GET single driver endpoint exists"
else
    echo "  ✗ GET single driver endpoint MISSING"
fi

if grep -q "POST создание" /home/runner/work/TRANSFER/TRANSFER/api/drivers.php; then
    echo "  ✓ POST create endpoint exists"
else
    echo "  ✗ POST create endpoint MISSING"
fi

if grep -q "PUT update" /home/runner/work/TRANSFER/TRANSFER/api/drivers.php; then
    echo "  ✓ PUT update endpoint exists"
else
    echo "  ✗ PUT update endpoint MISSING"
fi

if grep -q "DELETE" /home/runner/work/TRANSFER/TRANSFER/api/drivers.php; then
    echo "  ✓ DELETE endpoint exists"
else
    echo "  ✗ DELETE endpoint MISSING"
fi

echo ""
echo "5. Checking security features..."
echo ""

# Check for password hashing
if grep -q "password_hash" /home/runner/work/TRANSFER/TRANSFER/api/drivers.php; then
    echo "  ✓ Password hashing implemented"
else
    echo "  ✗ Password hashing MISSING"
fi

# Check for activity logging
if grep -q "activity_log" /home/runner/work/TRANSFER/TRANSFER/api/drivers.php; then
    echo "  ✓ Activity logging implemented"
else
    echo "  ✗ Activity logging MISSING"
fi

# Check for validation
if grep -q "required.*field" /home/runner/work/TRANSFER/TRANSFER/api/drivers.php; then
    echo "  ✓ Field validation implemented"
else
    echo "  ✗ Field validation MISSING"
fi

echo ""
echo "6. Checking table structure..."
echo ""

# Check if table has required columns
TABLE_COLUMNS=(
    "ФИО"
    "Email"
    "Город"
    "Статус"
    "Компания"
    "Телефон"
    "Действия"
)

for column in "${TABLE_COLUMNS[@]}"; do
    if grep -q "$column" /home/runner/work/TRANSFER/TRANSFER/drivers.php; then
        echo "  ✓ Column '$column' found"
    else
        echo "  ✗ Column '$column' MISSING"
    fi
done

echo ""
echo "7. Checking JavaScript functions..."
echo ""

# Check for JS functions
JS_FUNCTIONS=(
    "loadDrivers"
    "openDriverForm"
    "loadCompaniesForSelect"
    "viewDriver"
    "editDriver"
    "deleteDriver"
)

for func in "${JS_FUNCTIONS[@]}"; do
    if grep -q "function $func" /home/runner/work/TRANSFER/TRANSFER/drivers.php; then
        echo "  ✓ Function '$func' found"
    else
        echo "  ✗ Function '$func' MISSING"
    fi
done

echo ""
echo "8. Checking CSS..."
echo ""

if grep -q "modal-lg" /home/runner/work/TRANSFER/TRANSFER/css/modals.css; then
    echo "  ✓ modal-lg class found in CSS"
else
    echo "  ✗ modal-lg class MISSING in CSS"
fi

echo ""
echo "=================================================="
echo "VERIFICATION COMPLETE"
echo "=================================================="
echo ""

if [ $MISSING_FIELDS -eq 0 ]; then
    echo "✅ All form fields are present"
else
    echo "⚠️  $MISSING_FIELDS form fields are missing"
fi

echo ""
echo "Please review the results above."
echo "To test the functionality, ensure the database is running and execute:"
echo "  php migrations/add_driver_fields.php"
echo ""
