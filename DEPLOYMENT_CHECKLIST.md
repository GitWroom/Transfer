# Deployment Checklist - API/UI Error Fixes

## Pre-Deployment Verification

- [x] All PHP files pass syntax checks
- [x] Code review completed with no remaining issues
- [x] Migration scripts tested for idempotency
- [x] Documentation updated (README, VERIFICATION_GUIDE, API_UI_FIXES_SUMMARY)
- [x] Quick start script created for automated testing

## Deployment Steps

### 1. Backup Current System
```bash
# Backup database
docker exec crm-db mysqldump -u crm_user -pcrm_password crm_proftransfer > backup_$(date +%Y%m%d_%H%M%S).sql

# Backup code (if not using git)
tar -czf code_backup_$(date +%Y%m%d_%H%M%S).tar.gz /path/to/TRANSFER
```

### 2. Pull Latest Changes
```bash
cd /path/to/TRANSFER
git fetch origin
git checkout copilot/fix-api-ui-errors-and-crud
git pull origin copilot/fix-api-ui-errors-and-crud
```

### 3. Stop Existing Containers
```bash
docker-compose down
# OR
docker compose down
```

### 4. Rebuild and Start Containers
```bash
docker-compose up -d --build
# OR
docker compose up -d --build
```

### 5. Wait for Services to Start
```bash
echo "Waiting for services to start..."
sleep 15
```

### 6. Verify Containers are Running
```bash
docker ps
# Should see: crm-web, crm-db, crm-phpmyadmin
```

### 7. Check Container Logs
```bash
docker logs crm-web --tail 50
docker logs crm-db --tail 50
```

### 8. Run Migration Script (Optional - Auto-runs on page load)
```bash
docker exec crm-web php /var/www/html/migrations/ensure_schema_columns.php
```

### 9. Initialize Error Log
```bash
docker exec crm-web touch /tmp/php_errors.log
docker exec crm-web chmod 666 /tmp/php_errors.log
```

## Post-Deployment Verification

### Database Verification

**Check notifications table:**
```bash
docker exec crm-db mysql -u crm_user -pcrm_password crm_proftransfer -e "DESCRIBE notifications;"
```

Expected columns:
- id
- user_id
- type
- title
- message
- related_type
- related_id
- is_read
- created_at

**Check companies table:**
```bash
docker exec crm-db mysql -u crm_user -pcrm_password crm_proftransfer -e "SHOW COLUMNS FROM companies WHERE Field IN ('is_customer', 'dispatcher_phone', 'dispatcher_name', 'city', 'is_active');"
```

Expected: 5 rows

**Check applications table:**
```bash
docker exec crm-db mysql -u crm_user -pcrm_password crm_proftransfer -e "SHOW COLUMNS FROM applications WHERE Field IN ('is_active', 'order_amount', 'payment_status');"
```

Expected: 3 rows

**Check drivers table:**
```bash
docker exec crm-db mysql -u crm_user -pcrm_password crm_proftransfer -e "SHOW COLUMNS FROM drivers WHERE Field = 'email';"
```

Expected: 1 row

### API Verification

**Test authentication:**
```bash
curl -c /tmp/cookies.txt -X POST http://localhost:8080/login.php \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin123"}'
```

Expected: `{"success":true,...}`

**Test companies API:**
```bash
curl -b /tmp/cookies.txt http://localhost:8080/api/companies.php?list=1
```

Expected: `{"success":true,"items":[...]}`

**Test notifications API:**
```bash
curl -b /tmp/cookies.txt http://localhost:8080/api/notifications.php?action=getCount
```

Expected: `{"success":true,"count":...}`

**Test drivers API:**
```bash
curl -b /tmp/cookies.txt http://localhost:8080/api/drivers.php?list=1
```

Expected: `{"success":true,"items":[...]}`

**Test vehicles API:**
```bash
curl -b /tmp/cookies.txt http://localhost:8080/api/vehicles.php?list=1
```

Expected: `{"success":true,"items":[...]}`

**Test applications API:**
```bash
curl -b /tmp/cookies.txt http://localhost:8080/api/applications.php?list=1
```

Expected: `{"success":true,"items":[...]}`

### UI Verification

**Access the application:**
1. Open browser to http://localhost:8080
2. Login with admin/admin123
3. Check for JavaScript errors in console (F12)

**Test UI functionality:**
- [ ] Dashboard loads without errors
- [ ] Companies page loads
- [ ] Drivers page loads
- [ ] Vehicles page loads
- [ ] Applications page loads
- [ ] Users page loads (admin only)
- [ ] Notifications sidebar appears and works
- [ ] Modal windows open without errors
- [ ] Company dropdown in driver/vehicle forms loads
- [ ] No 500 errors in network tab

### Error Log Verification

**Monitor error log:**
```bash
docker exec crm-web tail -f /tmp/php_errors.log
```

- [ ] No critical errors appear during normal operation
- [ ] Errors are logged with timestamps and stack traces
- [ ] Error log file is writable

### Performance Check

**Check response times:**
```bash
time curl -b /tmp/cookies.txt http://localhost:8080/api/companies.php?list=1 > /dev/null 2>&1
```

Expected: < 1 second

**Check memory usage:**
```bash
docker stats --no-stream
```

Expected: crm-web < 200MB, crm-db < 500MB

## Smoke Tests

Run the comprehensive verification guide:
```bash
# See VERIFICATION_GUIDE.md for complete checklist
```

### Critical Tests (Must Pass)

- [ ] Login works
- [ ] Companies CRUD works (Create, Read, Update, Delete)
- [ ] Drivers CRUD works
- [ ] Vehicles CRUD works
- [ ] Applications CRUD works
- [ ] Users CRUD works (admin only)
- [ ] Notifications display and mark as read
- [ ] No 500 errors in any API
- [ ] No JavaScript errors in UI
- [ ] Session persists across page loads

### Optional Tests

- [ ] Payments CRUD works
- [ ] Payment gateway integration works
- [ ] Export functionality works
- [ ] Analytics/reports load
- [ ] Real-time notifications work (SSE)

## Rollback Procedure (If Needed)

If critical issues are found:

```bash
# 1. Stop containers
docker-compose down

# 2. Restore code
git checkout main
# OR restore from backup
tar -xzf code_backup_YYYYMMDD_HHMMSS.tar.gz

# 3. Restore database (if needed)
docker-compose up -d db
docker exec -i crm-db mysql -u crm_user -pcrm_password crm_proftransfer < backup_YYYYMMDD_HHMMSS.sql

# 4. Restart services
docker-compose up -d
```

## Success Criteria

All of the following must be true:
- ✅ All containers running
- ✅ All database tables have required columns
- ✅ All API endpoints return valid responses (no 500s)
- ✅ UI loads without JavaScript errors
- ✅ CRUD operations work for all entities
- ✅ Error logging is functional
- ✅ No data loss from migration
- ✅ Session/login works correctly
- ✅ Performance is acceptable (< 1s response times)

## Post-Deployment Tasks

- [ ] Monitor error log for 24 hours
- [ ] Review user feedback
- [ ] Check for any edge cases in production data
- [ ] Update production documentation
- [ ] Notify team of deployment completion
- [ ] Schedule follow-up review in 1 week

## Troubleshooting

**Issue**: Containers won't start
**Solution**: Check logs with `docker logs crm-web` and `docker logs crm-db`

**Issue**: Database columns not added
**Solution**: Run migration script manually: `docker exec crm-web php /var/www/html/migrations/ensure_schema_columns.php`

**Issue**: API returns 500 errors
**Solution**: Check `/tmp/php_errors.log` for details: `docker exec crm-web cat /tmp/php_errors.log`

**Issue**: UI shows errors
**Solution**: Check browser console (F12) and network tab for failed requests

**Issue**: Session/login not working
**Solution**: Clear browser cookies, check session directory: `docker exec crm-web ls -la /tmp`

## Support Contacts

- Development Team: [Your contact info]
- Database Admin: [Your contact info]
- DevOps Team: [Your contact info]

## References

- [VERIFICATION_GUIDE.md](VERIFICATION_GUIDE.md) - Complete testing checklist
- [API_UI_FIXES_SUMMARY.md](API_UI_FIXES_SUMMARY.md) - Implementation details
- [README.md](README.md) - Updated with troubleshooting section
- [quick_start_test.sh](quick_start_test.sh) - Automated test script

---

**Deployment Date**: _______________  
**Deployed By**: _______________  
**Verification Status**: [ ] Pass [ ] Fail  
**Notes**: _______________________________________________
