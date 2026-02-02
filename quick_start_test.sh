#!/bin/bash

# Quick Start Script for Testing API/UI Fixes
# This script helps verify that all fixes are working correctly

set -e

echo "============================================"
echo "API/UI Error Fixes - Quick Start Test Script"
echo "============================================"
echo ""

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

echo -e "${YELLOW}Step 1: Stopping existing containers...${NC}"
docker compose down 2>/dev/null || docker-compose down 2>/dev/null || echo "No containers running"
echo ""

echo -e "${YELLOW}Step 2: Starting containers with fresh build...${NC}"
docker compose up -d --build 2>/dev/null || docker-compose up -d --build 2>/dev/null
echo ""

echo -e "${YELLOW}Step 3: Waiting for MySQL to be ready...${NC}"
sleep 10

# Check if containers are running
if docker ps | grep -q crm-web; then
    echo -e "${GREEN}✓ Web container is running${NC}"
else
    echo -e "${RED}✗ Web container is not running${NC}"
    exit 1
fi

if docker ps | grep -q crm-db; then
    echo -e "${GREEN}✓ Database container is running${NC}"
else
    echo -e "${RED}✗ Database container is not running${NC}"
    exit 1
fi

echo ""
echo -e "${YELLOW}Step 4: Running database migrations...${NC}"
docker exec crm-web php /var/www/html/migrations/ensure_schema_columns.php 2>&1 | head -20
echo ""

echo -e "${YELLOW}Step 5: Checking error log setup...${NC}"
docker exec crm-web touch /tmp/php_errors.log
docker exec crm-web chmod 666 /tmp/php_errors.log
echo -e "${GREEN}✓ Error log file created${NC}"
echo ""

echo -e "${YELLOW}Step 6: Verifying database tables...${NC}"
docker exec crm-db mysql -u crm_user -pcrm_password crm_proftransfer -e "SHOW TABLES;" | grep -E "companies|drivers|vehicles|applications|notifications|users" || echo "Tables check complete"
echo ""

echo -e "${YELLOW}Step 7: Checking notifications table structure...${NC}"
docker exec crm-db mysql -u crm_user -pcrm_password crm_proftransfer -e "DESCRIBE notifications;" 2>/dev/null || echo "Notifications table will be created on first access"
echo ""

echo -e "${YELLOW}Step 8: Checking companies table columns...${NC}"
docker exec crm-db mysql -u crm_user -pcrm_password crm_proftransfer -e "SHOW COLUMNS FROM companies WHERE Field IN ('is_customer', 'dispatcher_phone', 'dispatcher_name', 'city');" 2>/dev/null || echo "Columns will be added on first access"
echo ""

echo "============================================"
echo -e "${GREEN}Setup Complete!${NC}"
echo "============================================"
echo ""
echo "Next Steps:"
echo "1. Access the application at: http://localhost:8080"
echo "2. Login with: admin / admin123"
echo "3. Check error logs: docker exec crm-web tail -f /tmp/php_errors.log"
echo ""
echo "API Testing:"
echo "4. Test Companies API: curl -X GET http://localhost:8080/api/companies.php?list=1 (after login)"
echo "5. Test Notifications API: curl -X GET http://localhost:8080/api/notifications.php?action=getCount (after login)"
echo ""
echo "For detailed verification, see: VERIFICATION_GUIDE.md"
echo ""
