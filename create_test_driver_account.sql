-- ============================================
-- Test Driver Portal Data (driver@test.com)
-- ============================================
-- Creates:
-- 1) User (driver@test.com / password123)
-- 2) Driver profile (Иван Иванов)
-- 3) Vehicle (Toyota Camry 2022 АВ123СВ)
-- 4) 5 completed applications with different dates
--
-- Notes:
-- - This script is idempotent: it removes existing driver@test.com records
--   (and related driver/vehicle/applications) before inserting fresh ones.
-- - Password hash is bcrypt ($2y$), compatible with PHP password_verify().

SET NAMES utf8mb4;

-- Ensure companies exist
INSERT INTO companies (name, is_customer, created_at)
SELECT 'ООО "Тест-Исполнитель"', 0, NOW()
WHERE NOT EXISTS (SELECT 1 FROM companies WHERE is_customer = 0);

INSERT INTO companies (name, is_customer, created_at)
SELECT 'ООО "Тест-Клиент"', 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM companies WHERE is_customer = 1);

SET @executor_company_id = (SELECT id FROM companies WHERE is_customer = 0 ORDER BY id ASC LIMIT 1);
SET @customer_company_id = (SELECT id FROM companies WHERE is_customer = 1 ORDER BY id ASC LIMIT 1);

-- Cleanup existing data
SET @user_id = (SELECT id FROM users WHERE email = 'driver@test.com' OR username = 'driver' LIMIT 1);
SET @driver_id = (SELECT id FROM drivers WHERE user_id = @user_id LIMIT 1);

DELETE FROM applications WHERE driver_id = @driver_id;
DELETE FROM vehicles WHERE assigned_driver_id = @driver_id OR current_driver_id = @driver_id;
DELETE FROM drivers WHERE id = @driver_id;
DELETE FROM users WHERE id = @user_id;

-- Password hash for 'password123'
SET @password_hash = '$2y$12$AF4ntd5GaHVSgUvpe9fHQu28wlXviJT0SC0oWmCOqsbhAOiqFRo.K';

-- Create user
INSERT INTO users (
    username,
    email,
    phone,
    full_name,
    role,
    company_id,
    is_active,
    password,
    password_hash,
    created_at
) VALUES (
    'driver',
    'driver@test.com',
    '+79991234567',
    'Иван Иванов',
    'driver',
    @executor_company_id,
    1,
    @password_hash,
    @password_hash,
    NOW()
);

SET @user_id = LAST_INSERT_ID();

-- Create driver profile
INSERT INTO drivers (
    user_id,
    company_id,
    full_name,
    phone,
    email,
    status,
    driver_status,
    rating,
    completed_applications,
    last_trip_date,
    total_income,
    avg_client_rating,
    created_at
) VALUES (
    @user_id,
    @executor_company_id,
    'Иван Иванов',
    '+79991234567',
    'driver@test.com',
    'active',
    'online',
    4.8,
    5,
    DATE_SUB(NOW(), INTERVAL 1 DAY),
    5900.00,
    4.8,
    NOW()
);

SET @driver_id = LAST_INSERT_ID();

-- Create vehicle
INSERT INTO vehicles (
    company_id,
    brand,
    model,
    year,
    plate,
    color,
    status,
    assigned_driver_id,
    current_driver_id,
    created_at
) VALUES (
    @executor_company_id,
    'Toyota',
    'Camry',
    2022,
    'АВ123СВ',
    'Чёрный',
    'available',
    @driver_id,
    @driver_id,
    NOW()
);

SET @vehicle_id = LAST_INSERT_ID();

-- Create 5 completed applications
INSERT INTO applications (
    app_number,
    executor_company_id,
    customer_company_id,
    driver_id,
    vehicle_id,
    trip_date,
    status,
    city,
    point_a_city,
    point_a_address,
    point_b_city,
    point_b_address,
    customer_name,
    customer_phone,
    customer_cost,
    executor_cost,
    created_at
) VALUES
(
    'APP-DRV-001',
    @executor_company_id,
    @customer_company_id,
    @driver_id,
    @vehicle_id,
    DATE_SUB(NOW(), INTERVAL 5 DAY),
    'completed',
    'Москва',
    'Метро Красные Ворота',
    'Метро Красные Ворота',
    'Парк Горького',
    'Парк Горького',
    'Клиент',
    '+79990000000',
    850.00,
    850.00,
    NOW()
),
(
    'APP-DRV-002',
    @executor_company_id,
    @customer_company_id,
    @driver_id,
    @vehicle_id,
    DATE_SUB(NOW(), INTERVAL 4 DAY),
    'completed',
    'Москва',
    'ул. Тверская, 15',
    'ул. Тверская, 15',
    'аэропорт Домодедово',
    'аэропорт Домодедово',
    'Клиент',
    '+79990000000',
    1500.00,
    1500.00,
    NOW()
),
(
    'APP-DRV-003',
    @executor_company_id,
    @customer_company_id,
    @driver_id,
    @vehicle_id,
    DATE_SUB(NOW(), INTERVAL 3 DAY),
    'completed',
    'Москва',
    'Станция метро Арбатская',
    'Станция метро Арбатская',
    'ТЦ Афимолл',
    'ТЦ Афимолл',
    'Клиент',
    '+79990000000',
    1650.00,
    1650.00,
    NOW()
),
(
    'APP-DRV-004',
    @executor_company_id,
    @customer_company_id,
    @driver_id,
    @vehicle_id,
    DATE_SUB(NOW(), INTERVAL 2 DAY),
    'completed',
    'Москва',
    'Офис на ул. Новый Арбат',
    'Офис на ул. Новый Арбат',
    'отель Metropol',
    'отель Metropol',
    'Клиент',
    '+79990000000',
    700.00,
    700.00,
    NOW()
),
(
    'APP-DRV-005',
    @executor_company_id,
    @customer_company_id,
    @driver_id,
    @vehicle_id,
    DATE_SUB(NOW(), INTERVAL 1 DAY),
    'completed',
    'Москва',
    'Жилой комплекс на Садовом кольце',
    'Жилой комплекс на Садовом кольце',
    'МДЦ',
    'МДЦ',
    'Клиент',
    '+79990000000',
    1200.00,
    1200.00,
    NOW()
);

-- Verification
SELECT u.id AS user_id, u.email, u.phone, u.role,
       d.id AS driver_id, d.full_name, d.driver_status, d.rating, d.total_income,
       v.id AS vehicle_id, v.brand, v.model, v.year, v.plate, v.color, v.status
FROM users u
LEFT JOIN drivers d ON d.user_id = u.id
LEFT JOIN vehicles v ON v.assigned_driver_id = d.id
WHERE u.email = 'driver@test.com';

SELECT COUNT(*) AS completed_orders,
       COALESCE(SUM(executor_cost), 0) AS total_earnings
FROM applications
WHERE driver_id = @driver_id AND status = 'completed';
