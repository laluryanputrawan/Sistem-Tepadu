<?php
/**
 * Centralized Database Connection Manager (PDO Singleton)
 */

namespace Config;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?PDO $instance = null;

    /**
     * Get Singleton Instance of PDO Connection
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $config = require __DIR__ . '/app.php';
            $dbConfig = $config['db'];

            $dsn = sprintf(
                "mysql:host=%s;port=%d;dbname=%s;charset=%s",
                $dbConfig['host'],
                $dbConfig['port'],
                $dbConfig['dbname'],
                $dbConfig['charset']
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ];

            try {
                self::$instance = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], $options);
            } catch (PDOException $e) {
                // If database does not exist, try creating it dynamically for zero-friction setup
                if ($e->getCode() == 1049) {
                    self::createDatabaseIfNotExists($dbConfig, $options);
                    self::$instance = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], $options);
                } else {
                    throw new RuntimeException("Database connection failure: " . $e->getMessage(), (int)$e->getCode(), $e);
                }
            }
        }

        return self::$instance;
    }

    /**
     * Create Database if it does not exist yet
     */
    private static function createDatabaseIfNotExists(array $dbConfig, array $options): void
    {
        $serverDsn = sprintf(
            "mysql:host=%s;port=%d;charset=%s",
            $dbConfig['host'],
            $dbConfig['port'],
            $dbConfig['charset']
        );
        $pdo = new PDO($serverDsn, $dbConfig['username'], $dbConfig['password'], $options);
        $dbname = "`" . str_replace("`", "``", $dbConfig['dbname']) . "`";
        $pdo->exec("CREATE DATABASE IF NOT EXISTS {$dbname} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    }
}
