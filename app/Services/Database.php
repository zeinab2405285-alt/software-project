<?php
declare(strict_types=1);

namespace SIS\Services;

use PDO;
use PDOException;

/** Singleton: one PDO connection shared by the whole request. */
final class Database
{
    private static ?PDO $connection = null;

    private function __construct()
    {
    }

    public static function connection(): PDO
    {
        if (self::$connection === null) {
            $c = require __DIR__ . '/../../config/database.php';
            try {
                self::$connection = new PDO(
                    "mysql:host={$c['host']};dbname={$c['database']};charset={$c['charset']}",
                    $c['username'],
                    $c['password'],
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );
            } catch (PDOException $e) {
                error_log('SIS database connection failed: ' . $e->getMessage());
                http_response_code(503);
                exit('The database is not available. Start MySQL and import database/sis.sql (see README.md).');
            }
        }
        return self::$connection;
    }
}
