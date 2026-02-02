#!/bin/bash

# Script to create test driver account driver@test.com
# This script runs the PHP script inside the Docker container

set -e

echo "=== CREATE TEST DRIVER ACCOUNT ==="
echo ""

# Check if Docker container is running
if ! docker ps | grep -q "crm-web"; then
    echo "❌ Docker container 'crm-web' is not running"
    echo ""
    echo "Please start the containers first:"
    echo "  docker-compose up -d"
    echo ""
    exit 1
fi

echo "✅ Docker container 'crm-web' is running"
echo ""

# Run the PHP script inside the container
echo "📝 Creating test driver account..."
echo ""
docker exec crm-web php /var/www/html/create_test_driver_account.php

echo ""
echo "=== VERIFYING ACCOUNT ==="
echo ""
docker exec crm-web php /var/www/html/verify_test_driver_account.php

echo ""
echo "=== DONE ==="
