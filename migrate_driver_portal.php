<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php';

$result = [
    'success' => true,
    'actions' => [],
    'errors' => [],
];

$log = function (string $message, string $level = 'info') use (&$result): void {
    $result['actions'][] = [
        'level' => $level,
        'message' => $message,
        'time' => date('c'),
    ];
};

$fail = function (string $message) use (&$result, $log): void {
    $result['success'] = false;
    $result['errors'][] = $message;
    $log($message, 'error');
};

try {
    $pdo = Database::getInstance()->getConnection();

    $getColumnType = function (string $table, string $column) use ($pdo): ?string {
        $stmt = $pdo->prepare('SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $stmt->execute([$table, $column]);
        $type = $stmt->fetchColumn();

        return $type !== false ? (string)$type : null;
    };

    $addColumnIfMissing = function (string $table, string $column, string $definition) use ($pdo, $log): void {
        if (!columnExists($pdo, $table, $column)) {
            $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
            $log("Added column {$table}.{$column}", 'success');
        } else {
            $log("Column {$table}.{$column} already exists", 'skip');
        }
    };

    $ensureColumnDefinition = function (string $table, string $column, string $expectedTypePrefix, string $modifyDefinition) use ($pdo, $log, $getColumnType): void {
        $currentType = $getColumnType($table, $column);
        if ($currentType === null) {
            return;
        }

        if (stripos($currentType, $expectedTypePrefix) !== 0) {
            try {
                $pdo->exec("ALTER TABLE {$table} MODIFY COLUMN {$column} {$modifyDefinition}");
                $log("Adjusted column {$table}.{$column} to {$modifyDefinition}", 'success');
            } catch (Throwable $e) {
                $log("Could not adjust column {$table}.{$column} (current: {$currentType}): {$e->getMessage()}", 'warn');
            }
        }
    };

    $addForeignKeyIfMissing = function (string $table, string $constraintName, string $sql) use ($pdo, $log): void {
        if (!constraintExists($pdo, $table, $constraintName)) {
            $pdo->exec($sql);
            $log("Added FK {$constraintName} on {$table}", 'success');
        } else {
            $log("FK {$constraintName} already exists on {$table}", 'skip');
        }
    };

    $createTableIfMissing = function (string $table, string $createSql) use ($pdo, $log): void {
        if (!tableExists($pdo, $table)) {
            $pdo->exec($createSql);
            $log("Created table {$table}", 'success');
        } else {
            $log("Table {$table} already exists", 'skip');
        }
    };

    $log('Starting driver portal schema migration...');

    // drivers
    $addColumnIfMissing('drivers', 'driver_status', "VARCHAR(50) DEFAULT 'online'");
    $addColumnIfMissing('drivers', 'documents', 'JSON DEFAULT NULL');

    if (columnExists($pdo, 'drivers', 'driver_status')) {
        $ensureColumnDefinition('drivers', 'driver_status', 'varchar(50)', "VARCHAR(50) DEFAULT 'online'");
    }
    if (columnExists($pdo, 'drivers', 'documents')) {
        $ensureColumnDefinition('drivers', 'documents', 'json', 'JSON DEFAULT NULL');
    }

    if (!columnExists($pdo, 'drivers', 'photo')) {
        $addColumnIfMissing('drivers', 'photo', 'LONGBLOB');
    } else {
        $log('Column drivers.photo exists', 'skip');
    }

    // vehicles
    $addColumnIfMissing('vehicles', 'current_driver_id', 'INT DEFAULT NULL');
    $addColumnIfMissing('vehicles', 'assigned_driver_id', 'INT DEFAULT NULL');

    if (columnExists($pdo, 'vehicles', 'current_driver_id')) {
        $ensureColumnDefinition('vehicles', 'current_driver_id', 'int', 'INT DEFAULT NULL');
    }
    if (columnExists($pdo, 'vehicles', 'assigned_driver_id')) {
        $ensureColumnDefinition('vehicles', 'assigned_driver_id', 'int', 'INT DEFAULT NULL');
    }

    if (!columnExists($pdo, 'vehicles', 'status')) {
        $addColumnIfMissing('vehicles', 'status', "VARCHAR(50) DEFAULT 'active'");
    } else {
        $log('Column vehicles.status exists', 'skip');
    }

    $addForeignKeyIfMissing(
        'vehicles',
        'fk_vehicles_current_driver_id',
        'ALTER TABLE vehicles ADD CONSTRAINT fk_vehicles_current_driver_id FOREIGN KEY (current_driver_id) REFERENCES drivers(id) ON DELETE SET NULL'
    );

    $addForeignKeyIfMissing(
        'vehicles',
        'fk_vehicles_assigned_driver_id',
        'ALTER TABLE vehicles ADD CONSTRAINT fk_vehicles_assigned_driver_id FOREIGN KEY (assigned_driver_id) REFERENCES drivers(id) ON DELETE SET NULL'
    );

    // vehicle_maintenance
    $createTableIfMissing('vehicle_maintenance', "CREATE TABLE IF NOT EXISTS vehicle_maintenance (
        id INT PRIMARY KEY AUTO_INCREMENT,
        vehicle_id INT NOT NULL,
        driver_id INT,
        type VARCHAR(50) NOT NULL,
        description TEXT NOT NULL,
        cost DECIMAL(10,2) DEFAULT 0,
        maintenance_date DATETIME NOT NULL,
        notes TEXT,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_vehicle_maintenance_vehicle_id FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
        CONSTRAINT fk_vehicle_maintenance_driver_id FOREIGN KEY (driver_id) REFERENCES drivers(id),
        CONSTRAINT fk_vehicle_maintenance_created_by FOREIGN KEY (created_by) REFERENCES users(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // driver_documents
    $createTableIfMissing('driver_documents', "CREATE TABLE IF NOT EXISTS driver_documents (
        id INT PRIMARY KEY AUTO_INCREMENT,
        driver_id INT NOT NULL,
        document_type VARCHAR(100) NOT NULL,
        file_name VARCHAR(255) NOT NULL,
        file_size INT NOT NULL,
        file_data LONGBLOB NOT NULL,
        expiry_date DATE,
        is_verified TINYINT DEFAULT 0,
        verified_by INT,
        verified_at TIMESTAMP NULL,
        is_active TINYINT DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_driver_documents_driver_id FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE,
        CONSTRAINT fk_driver_documents_verified_by FOREIGN KEY (verified_by) REFERENCES users(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // driver_alerts
    $createTableIfMissing('driver_alerts', "CREATE TABLE IF NOT EXISTS driver_alerts (
        id INT PRIMARY KEY AUTO_INCREMENT,
        driver_id INT NOT NULL,
        application_id INT,
        alert_type VARCHAR(50) NOT NULL,
        latitude DECIMAL(10, 8),
        longitude DECIMAL(11, 8),
        message TEXT NOT NULL,
        status VARCHAR(50) DEFAULT 'open',
        is_resolved TINYINT DEFAULT 0,
        resolved_at TIMESTAMP NULL,
        resolved_by INT,
        resolution_notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_driver_alerts_driver_id FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE,
        CONSTRAINT fk_driver_alerts_application_id FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE SET NULL,
        CONSTRAINT fk_driver_alerts_resolved_by FOREIGN KEY (resolved_by) REFERENCES users(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $log('Driver portal schema migration finished');
} catch (Throwable $e) {
    $fail('Migration error: ' . $e->getMessage());
}

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
