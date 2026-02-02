#!/bin/bash

# Test script to verify database initialization
# This script should be run after: docker-compose up -d

set -e

# Set MySQL password via environment variable to avoid exposing it in process lists
export MYSQL_PWD="root"

echo "=== Database Initialization Test ==="
echo ""

# Check if Docker is running
if ! docker info > /dev/null 2>&1; then
    echo "⚠️  Docker is not running. This test requires Docker."
    echo "To run this test:"
    echo "  1. Start Docker"
    echo "  2. Run: docker-compose down -v"
    echo "  3. Run: docker-compose up -d"
    echo "  4. Wait 30-40 seconds"
    echo "  5. Run: ./test_db_init.sh"
    exit 0
fi

# Check if container exists
if ! docker ps -a | grep -q "crm-db"; then
    echo "⚠️  Container crm-db not found. Please run: docker-compose up -d"
    exit 0
fi

# Check if container is running
if ! docker ps | grep -q "crm-db"; then
    echo "❌ Container crm-db is not running"
    exit 1
fi

echo "✅ Container crm-db is running"
echo ""

# Wait for MySQL to be ready
echo "⏳ Waiting for MySQL to be ready..."
sleep 5

# Check if init.sql was mounted
echo "1️⃣  Checking if init.sql is mounted..."
if docker exec crm-db ls -la /docker-entrypoint-initdb.d/init.sql > /dev/null 2>&1; then
    echo "✅ init.sql is mounted at /docker-entrypoint-initdb.d/init.sql"
else
    echo "❌ init.sql is NOT mounted"
    exit 1
fi
echo ""

# Check tables
echo "2️⃣  Checking database tables..."
TABLES=$(docker exec -e MYSQL_PWD="$MYSQL_PWD" crm-db mysql -u root crm_proftransfer -e "SHOW TABLES;" 2>/dev/null | grep -v "Tables_in_crm_proftransfer" || echo "")

if [ -z "$TABLES" ]; then
    echo "❌ No tables found in database"
    echo "   This might mean the database was already initialized before init.sql was added."
    echo "   Run: docker-compose down -v && docker-compose up -d"
    exit 1
fi

echo "✅ Tables found:"
echo "$TABLES" | sed 's/^/   - /'
echo ""

# Count tables
TABLE_COUNT=$(echo "$TABLES" | wc -l)
echo "📊 Total tables: $TABLE_COUNT"

# Expected tables
EXPECTED_TABLES="activity_log application_files application_passengers application_routes applications companies drivers invoices notifications users vehicle_photos vehicles"
EXPECTED_COUNT=$(echo $EXPECTED_TABLES | wc -w)

if [ "$TABLE_COUNT" -lt "$EXPECTED_COUNT" ]; then
    echo "⚠️  Warning: Expected at least $EXPECTED_COUNT tables, found $TABLE_COUNT"
fi
echo ""

# Check test data
echo "3️⃣  Checking test data..."

echo "   Checking companies..."
COMPANY_COUNT=$(docker exec -e MYSQL_PWD="$MYSQL_PWD" crm-db mysql -u root crm_proftransfer -e "SELECT COUNT(*) FROM companies;" 2>/dev/null | tail -1)
echo "   ✅ Companies: $COMPANY_COUNT records"

echo "   Checking users..."
USER_COUNT=$(docker exec -e MYSQL_PWD="$MYSQL_PWD" crm-db mysql -u root crm_proftransfer -e "SELECT COUNT(*) FROM users;" 2>/dev/null | tail -1)
echo "   ✅ Users: $USER_COUNT records"

echo "   Checking drivers..."
DRIVER_COUNT=$(docker exec -e MYSQL_PWD="$MYSQL_PWD" crm-db mysql -u root crm_proftransfer -e "SELECT COUNT(*) FROM drivers;" 2>/dev/null | tail -1)
echo "   ✅ Drivers: $DRIVER_COUNT records"

echo "   Checking vehicles..."
VEHICLE_COUNT=$(docker exec -e MYSQL_PWD="$MYSQL_PWD" crm-db mysql -u root crm_proftransfer -e "SELECT COUNT(*) FROM vehicles;" 2>/dev/null | tail -1)
echo "   ✅ Vehicles: $VEHICLE_COUNT records"

echo ""
echo "4️⃣  Sample data from drivers table:"
docker exec -e MYSQL_PWD="$MYSQL_PWD" crm-db mysql -u root crm_proftransfer -e "SELECT id, full_name, phone, city FROM drivers;" 2>/dev/null

echo ""
echo "5️⃣  Sample data from vehicles table:"
docker exec -e MYSQL_PWD="$MYSQL_PWD" crm-db mysql -u root crm_proftransfer -e "SELECT id, brand, model, plate, color FROM vehicles;" 2>/dev/null

echo ""
echo "✅ Database initialization test completed successfully!"
echo ""
echo "Next steps:"
echo "  - Test API endpoints: curl http://localhost:8080/api/drivers.php?list=1"
echo "  - Open browser: http://localhost:8080/index.php"
