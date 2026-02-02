#!/bin/bash
set -e

echo "=== CRM.PROFTRANSFER Docker Entrypoint ==="
echo "Starting application initialization..."

# Wait for database to be ready
echo "Waiting for database to be ready..."
until php -r "
\$host = getenv('DB_HOST');
\$dbname = getenv('DB_NAME');
\$user = getenv('DB_USER');
\$pass = getenv('DB_PASSWORD') ?: getenv('DB_PASS');
try {
    \$pdo = new PDO(\"mysql:host=\$host;dbname=\$dbname\", \$user, \$pass);
    echo 'Database connection successful';
    exit(0);
} catch (PDOException \$e) {
    exit(1);
}" 2>/dev/null; do
    echo "Database not ready yet, waiting..."
    sleep 2
done

echo "Database is ready!"

# Check if we should skip database initialization (to preserve existing data)
if [ "${SKIP_INIT_DB}" = "1" ]; then
    echo "SKIP_INIT_DB=1: Skipping full database initialization to preserve existing data"
else
    # Create initial database tables if they don't exist
    echo "Creating database tables..."
    php /var/www/html/init_database.php
fi

# Always run schema fix migration (safe to run multiple times)
echo "Running schema fix migration..."
php /var/www/html/migrations/fix_database_schema.php

# Create default admin user if needed
echo "Ensuring admin user exists..."
php /var/www/html/create_admin_user.php
if [ $? -ne 0 ]; then
    echo "WARNING: Failed to create/verify admin user (may already exist)"
fi

echo "=== Initialization Complete ==="
echo "Starting Apache..."

# Start Apache in foreground
exec apache2-foreground
