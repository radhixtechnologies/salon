<?php
/**
 * Database Configuration (PDO MySQL — Local XAMPP + Railway Cloud Env Vars)
 */
define('DB_HOST', getenv('MYSQLHOST') ?: (getenv('SALON_DB_HOST') ?: '127.0.0.1'));
define('DB_PORT', getenv('MYSQLPORT') ?: (getenv('SALON_DB_PORT') ?: '3306'));
define('DB_NAME', getenv('MYSQLDATABASE') ?: (getenv('SALON_DB_NAME') ?: 'salon_db'));
define('DB_USER', getenv('MYSQLUSER') ?: (getenv('SALON_DB_USER') ?: 'root'));
define('DB_PASS', getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : (getenv('SALON_DB_PASS') ?: ''));
define('DB_CHARSET', 'utf8mb4');

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

        // Auto-initialize schema on fresh cloud DB (e.g. Railway MySQL)
        static $bootstrapped = false;
        if (!$bootstrapped && getenv('MYSQLHOST')) {
            $bootstrapped = true;
            $hasSettings = $pdo->query("SHOW TABLES LIKE 'settings'")->fetchColumn();
            if (!$hasSettings) {
                $sqlFile = dirname(__DIR__) . '/database.sql';
                if (file_exists($sqlFile)) {
                    $sql = file_get_contents($sqlFile);
                    $sql = preg_replace('/^\s*CREATE DATABASE\b.*?;\s*$/mi', '', $sql);
                    $sql = preg_replace('/^\s*USE\s+`?salon_db`?\s*;\s*$/mi', '', $sql);
                    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
                    $pdo->exec($sql);
                    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
                }
            }
        }
    }
    return $pdo;
}
