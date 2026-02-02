<?php

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <title>Docker Configuration Verification</title>
    <style>
        body { font-family: monospace; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 2px solid #4CAF50; padding-bottom: 10px; }
        h2 { color: #555; margin-top: 30px; }
        .success { background: #e8f5e8; padding: 10px; margin: 10px 0; border-left: 4px solid #4CAF50; }
        .error { background: #ffebee; padding: 10px; margin: 10px 0; border-left: 4px solid #f44336; }
        .info { background: #e3f2fd; padding: 10px; margin: 10px 0; border-left: 4px solid #2196F3; }
        pre { background: #f8f8f8; padding: 15px; border-radius: 4px; overflow-x: auto; }
        .check { margin: 10px 0; }
        .check.ok::before { content: '✅ '; }
        .check.fail::before { content: '❌ '; }
        .check.warn::before { content: '⚠️  '; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Docker Configuration Verification</h1>
        <p>This script verifies that all Docker configuration variables are properly aligned.</p>
        
        <h2>📊 Environment Variables</h2>
        <pre>DB_HOST: "<?php echo getenv('DB_HOST') ?: 'Not set'; ?>"
DB_USER: "<?php echo getenv('DB_USER') ?: 'Not set'; ?>"
DB_NAME: "<?php echo getenv('DB_NAME') ?: 'Not set'; ?>"
DB_PASSWORD: "<?php echo getenv('DB_PASSWORD') ? '***' : 'Not set'; ?>"
APP_ENV: "<?php echo getenv('APP_ENV') ?: 'Not set'; ?>"</pre>
        
        <h2>✅ Verification Checks</h2>
        
        <?php
        $checks = [];
        
        // Check 1: DB_HOST should be 'db' for Docker
        $dbHost = getenv('DB_HOST');
        $checks[] = [
            'desc' => 'DB_HOST is set to "db" for Docker networking',
            'status' => $dbHost === 'db' ? 'ok' : ($dbHost ? 'warn' : 'fail')
        ];
        
        // Check 2: DB_NAME should be crm_proftransfer
        $dbName = getenv('DB_NAME');
        $checks[] = [
            'desc' => 'DB_NAME is "crm_proftransfer"',
            'status' => $dbName === 'crm_proftransfer' ? 'ok' : 'fail'
        ];
        
        // Check 3: DB_USER should be crm_user
        $dbUser = getenv('DB_USER');
        $checks[] = [
            'desc' => 'DB_USER is "crm_user"',
            'status' => $dbUser === 'crm_user' ? 'ok' : 'fail'
        ];
        
        // Check 4: DB_PASSWORD should be set
        $dbPass = getenv('DB_PASSWORD');
        $checks[] = [
            'desc' => 'DB_PASSWORD is set',
            'status' => $dbPass ? 'ok' : 'fail'
        ];
        
        foreach ($checks as $check) {
            echo "<div class='check {$check['status']}'>{$check['desc']}</div>";
        }
        
        // Test database connection
        echo "<h2>🧪 Database Connection Test</h2>";
        
        if (!defined('DB_HOST')) define('DB_HOST', $dbHost ?: '127.0.0.1');
        if (!defined('DB_USER')) define('DB_USER', $dbUser ?: 'crm_user');
        if (!defined('DB_PASS')) define('DB_PASS', $dbPass ?: '');
        if (!defined('DB_NAME')) define('DB_NAME', $dbName ?: 'crm_proftransfer');
        
        try {
            $pdo = new PDO("mysql:host=" . DB_HOST . ";port=3306;dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
            ]);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->exec("set names utf8mb4");
            echo "<div class='success'><strong>✅ SUCCESS:</strong> Connected to database " . DB_NAME . " at " . DB_HOST . "</div>";
            
            // Show database info
            $version = $pdo->query('SELECT VERSION()')->fetchColumn();
            echo "<div class='info'><strong>ℹ️ Database Version:</strong> " . htmlspecialchars($version) . "</div>";
            
            // Show tables
            $tables = $pdo->query("SHOW TABLES");
            echo "<div class='info'><strong>ℹ️ Tables found:</strong><br>";
            while ($row = $tables->fetch(PDO::FETCH_NUM)) {
                echo "  - " . htmlspecialchars($row[0]) . "<br>";
            }
            echo "</div>";
            
        } catch (PDOException $e) {
            echo "<div class='error'><strong>❌ CONNECTION ERROR:</strong> " . htmlspecialchars($e->getMessage()) . "</div>";
            echo "<div class='info'>Debug Info:<br>";
            echo "Host: " . DB_HOST . "<br>";
            echo "Database: " . DB_NAME . "<br>";
            echo "User: " . DB_USER . "<br>";
            echo "Make sure the Docker containers are running with: docker-compose up -d</div>";
        }
        
        echo "<h2>🐳 Docker Compose Setup</h2>";
        echo "<div class='info'><strong>🌐 Application:</strong> http://localhost:8080<br>";
        echo "<strong>🗄️ phpMyAdmin:</strong> http://localhost:8081<br>";
        echo "<strong>🗃️ Database:</strong> localhost:3306<br><br>";
        echo "<strong>To start:</strong> docker-compose up -d<br>";
        echo "<strong>To stop:</strong> docker-compose down<br>";
        echo "<strong>To reset everything:</strong> docker-compose down -v && docker-compose up -d</div>";
        
        echo "</div></body></html>";
        