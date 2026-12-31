<?php

declare(strict_types=1);
require_once __DIR__ . '/../../config/queries.php';

date_default_timezone_set('America/Sao_Paulo');

final class Database
{
    private static ?PDO $connection = null;

    private function __construct()
    {
    }

    public static function getConnection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = getenv('DB_HOST') ?: 'mysql';
        $database = getenv('DB_DATABASE') ?: 'bdfrota';
        $username = getenv('DB_USERNAME') ?: 'admin';
        $password = getenv('DB_PASSWORD') ?: '@F3r7n6c2';

        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8mb4',
            $host,
            $database
        );

        try {
            self::$connection = app_db_connect(
                $dsn,
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_PERSISTENT => false,
                ]
            );

            app_exec_strict(self::$connection, 
                "SET time_zone = '-03:00'"
            );

            return self::$connection;

        } catch (PDOException $e) {
            error_log(
                '[DATABASE] Erro de conexão: ' . $e->getMessage()
            );

            throw new RuntimeException(
                'Não foi possível conectar ao banco de dados.'
            );
        }
    }
}
