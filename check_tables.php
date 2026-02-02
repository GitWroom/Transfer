<?php
require_once 'config.php';
require_once 'includes/Database.php';

$db = Database::getInstance();
$conn = $db->getConnection();

$result = $conn->query('SHOW TABLES');
$tables = $result->fetchAll(PDO::FETCH_COLUMN);

echo "Current tables:\n";
foreach ($tables as $table) {
    echo "- $table\n";
}

// Check structure of key tables
if (in_array('applications', $tables)) {
    echo "\n\nApplications table structure:\n";
    $result = $conn->query('DESCRIBE applications');
    $columns = $result->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $column) {
        echo "  {$column['Field']} ({$column['Type']})\n";
    }
}

if (in_array('drivers', $tables)) {
    echo "\n\nDrivers table structure:\n";
    $result = $conn->query('DESCRIBE drivers');
    $columns = $result->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $column) {
        echo "  {$column['Field']} ({$column['Type']})\n";
    }
}

if (in_array('vehicles', $tables)) {
    echo "\n\nVehicles table structure:\n";
    $result = $conn->query('DESCRIBE vehicles');
    $columns = $result->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $column) {
        echo "  {$column['Field']} ({$column['Type']})\n";
    }
}

if (in_array('companies', $tables)) {
    echo "\n\nCompanies table structure:\n";
    $result = $conn->query('DESCRIBE companies');
    $columns = $result->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $column) {
        echo "  {$column['Field']} ({$column['Type']})\n";
    }
}
