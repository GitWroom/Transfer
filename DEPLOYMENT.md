# Deployment Guide for TRANSFER CRM

## Prerequisites

- Docker and Docker Compose installed
- Environment configured with SKIP_INIT_DB=1 to preserve data
- Access to the repository

## Deployment Steps

### 1. Stop Current Containers

```bash
docker-compose down
```

This will stop all running containers but preserve the MySQL data volume.

### 2. Pull Latest Changes

```bash
git pull origin main
```

### 3. Build and Start Containers

```bash
docker-compose up -d --build
```

The `--build` flag ensures Docker images are rebuilt with the latest code changes.

### 4. Run Database Schema Migration

The database schema migration will run automatically on container startup. However, if you need to run it manually:

```bash
docker exec crm-web php /var/www/html/migrations/fix_database_schema.php
```

This migration script:
- Adds missing columns to applications table (application_number, order_amount, payment_status, is_active)
- Adds email column to drivers table
- Standardizes field names (license_expiry_date, passenger_seats)
- Adds performance indexes
- Does NOT drop any existing data

### 5. Verify System Health

Check container status:
```bash
docker-compose ps
```

Check web application logs:
```bash
docker-compose logs -f web
```

Check database connectivity:
```bash
docker exec crm-web php /var/www/html/check_db.php
```

## Environment Variables

The following environment variables are configured in `.env.local` and `docker-compose.yml`:

- `DB_HOST=db` - MySQL database host
- `DB_USER=crm_user` - Database user
- `DB_PASSWORD=crm_password` - Database password (change in production!)
- `DB_NAME=crm_proftransfer` - Database name
- `SKIP_INIT_DB=1` - **CRITICAL**: Prevents dropping existing database tables
- `APP_ENV=local` - Application environment
- `DEBUG=true` - Enable debug mode

**Important**: Never remove or change `SKIP_INIT_DB=1` in production as this will drop all data!

## Post-Deployment Verification

After deployment, verify the following:

1. **Web Access**: Navigate to http://localhost:8080
2. **Login**: Test admin login
3. **API Endpoints**: Verify CRUD operations work
4. **KPIs**: Check dashboard shows live data
5. **Activity Log**: Verify sidebar shows recent activity
6. **Notifications**: Check notifications appear

## Rollback Procedure

If issues occur after deployment:

1. Stop the containers:
   ```bash
   docker-compose down
   ```

2. Checkout previous version:
   ```bash
   git checkout <previous-commit-hash>
   ```

3. Restart containers:
   ```bash
   docker-compose up -d
   ```

## Troubleshooting

### Containers won't start
- Check logs: `docker-compose logs`
- Verify ports 8080 and 3306 are available
- Check disk space: `df -h`

### Database connection errors
- Verify database container is running: `docker-compose ps`
- Check credentials in `.env.local`
- Wait 10-15 seconds after `docker-compose up` for database to initialize

### Migration errors
- Check migration log output
- Verify database user has ALTER privileges
- Run migration manually to see detailed errors

## Support

For issues or questions:
1. Check logs: `docker-compose logs -f`
2. Review error messages in browser console
3. Verify all services are running: `docker-compose ps`
4. Contact system administrator

## Additional Resources

- [README.md](README.md) - System overview
- [VERIFICATION_CHECKLIST.md](VERIFICATION_CHECKLIST.md) - Post-deployment verification
- [API.md](API.md) - API documentation
