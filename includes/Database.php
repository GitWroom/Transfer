<?php

/**
 * Database Connection Singleton Class
 * Инкапсулирует PDO подключение и предоставляет единую точку доступа
 */
class Database
{
    private static $instance = null;
    private $pdo;

    private function __construct()
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            DB_HOST,
            getenv('DB_PORT') ?: '3306',
            DB_NAME
        );

        try {
            $this->pdo = new PDO(
                $dsn,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4'
                ]
            );
        } catch (PDOException $e) {
            throw new RuntimeException('Ошибка подключения к БД: ' . $e->getMessage(), 0, $e);
        }
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function getConnection()
    {
        return $this->pdo;
    }

    public function prepare($query)
    {
        return $this->pdo->prepare($query);
    }

    public function exec($query)
    {
        return $this->pdo->exec($query);
    }

    public function query($query)
    {
        return $this->pdo->query($query);
    }
}
