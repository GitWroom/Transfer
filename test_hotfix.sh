#!/bin/bash
# Quick Test Script for HOTFIX Verification
# Run this after deployment to verify all endpoints

echo "╔══════════════════════════════════════════════════════════╗"
echo "║         HOTFIX API Endpoint Testing Script              ║"
echo "╚══════════════════════════════════════════════════════════╝"
echo ""

BASE_URL="${1:-http://localhost:8080}"
FAILED=0
PASSED=0

test_endpoint() {
    local name="$1"
    local url="$2"
    local method="${3:-GET}"
    local data="$4"
    
    echo -n "Testing $name... "
    
    if [ "$method" = "POST" ]; then
        response=$(curl -s -X POST "$url" -H "Content-Type: application/json" -d "$data" 2>&1)
    else
        response=$(curl -s "$url" 2>&1)
    fi
    
    # Check if response is valid JSON
    if echo "$response" | python3 -m json.tool >/dev/null 2>&1; then
        # Check if success field exists
        if echo "$response" | grep -q '"success"'; then
            echo "✅ PASS"
            PASSED=$((PASSED + 1))
            return 0
        else
            echo "⚠️  WARN - No success field"
            FAILED=$((FAILED + 1))
            return 1
        fi
    else
        echo "❌ FAIL - Invalid JSON"
        echo "Response: $response"
        FAILED=$((FAILED + 1))
        return 1
    fi
}

echo "Testing GET ?list=1 endpoints..."
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
test_endpoint "drivers" "$BASE_URL/api/drivers.php?list=1"
test_endpoint "vehicles" "$BASE_URL/api/vehicles.php?list=1"
test_endpoint "applications" "$BASE_URL/api/applications.php?list=1"
test_endpoint "companies" "$BASE_URL/api/companies.php?list=1"
test_endpoint "users" "$BASE_URL/api/users.php?list=1"
test_endpoint "invoices" "$BASE_URL/api/invoices.php?list=1"
test_endpoint "activities" "$BASE_URL/api/activities.php?list=1"

echo ""
echo "Testing POST endpoints..."
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"

# Test POST application (without total_sum)
APP_DATA='{"customer_name":"Test","customer_phone":"+79991234567","trip_date":"2026-01-25 15:30:00","service_type":"transfer","order_amount":3000,"city":"Москва"}'
test_endpoint "POST application" "$BASE_URL/api/applications.php" "POST" "$APP_DATA"

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "Test Results:"
echo "  ✅ Passed: $PASSED"
echo "  ❌ Failed: $FAILED"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"

if [ $FAILED -eq 0 ]; then
    echo "✅ All tests passed! System is working correctly."
    exit 0
else
    echo "❌ Some tests failed. Please review the output above."
    exit 1
fi
