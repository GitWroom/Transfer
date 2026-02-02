#!/bin/bash

# Driver Portal Test Data Initialization Script
# This script helps initialize and verify test data for the driver portal

echo "=== Driver Portal Test Data Setup ==="
echo ""

# Check if PHP is available
if ! command -v php &> /dev/null; then
    echo "❌ Error: PHP is not installed or not in PATH"
    echo ""
    echo "Please install PHP first, then run this script again."
    echo ""
    echo "On Ubuntu/Debian:"
    echo "  sudo apt-get update"
    echo "  sudo apt-get install php php-pdo php-mysql"
    echo ""
    exit 1
fi

# Check PHP version
PHP_VERSION=$(php -r 'echo PHP_VERSION;' | cut -d. -f1,2)
echo "✓ PHP version: $PHP_VERSION"
echo ""

# Run the initialization script
echo "Step 1: Initializing test data..."
echo "--------------------------------"
php init_driver_portal_test_data.php

if [ $? -ne 0 ]; then
    echo ""
    echo "❌ Initialization failed!"
    exit 1
fi

echo ""
echo "Step 2: Verifying test data..."
echo "------------------------------"
php verify_driver_portal_test_data.php

if [ $? -ne 0 ]; then
    echo ""
    echo "❌ Verification failed!"
    exit 1
fi

echo ""
echo "=== SETUP COMPLETE ==="
echo ""
echo "Driver portal test data is ready!"
echo ""
echo "Login credentials:"
echo "  Phone: +79991234567"
echo "  Password: password123"
echo ""
echo "For more information, see README_DRIVER_PORTAL_TEST_DATA.md"
echo ""
