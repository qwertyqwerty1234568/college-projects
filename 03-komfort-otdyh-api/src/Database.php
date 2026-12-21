<?php
declare(strict_types=1);

namespace KomfortOtdyh;

use PDO;
use RuntimeException;

// Подключение PDO к SQLite с автоматическим созданием схемы и загрузкой тестовых данных
final class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $rootDir = dirname(__DIR__);
        $storageDir = $rootDir . DIRECTORY_SEPARATOR . 'storage';
        $dbPath = $storageDir . DIRECTORY_SEPARATOR . 'komfort_otdyh.sqlite';

        if (!is_dir($storageDir) && !mkdir($storageDir, 0775, true) && !is_dir($storageDir)) {
            throw new RuntimeException('Не удалось создать директорию storage для базы данных.');
        }

        $isNew = !file_exists($dbPath) || filesize($dbPath) === 0;

        $pdo = new PDO('sqlite:' . $dbPath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA journal_mode = WAL;');
        $pdo->exec('PRAGMA busy_timeout = 5000;');

        // Регистрация UTF-8 функции нижнего регистра для корректного поиска по кириллице в SQLite
        if (method_exists($pdo, 'sqliteCreateFunction')) {
            $pdo->sqliteCreateFunction(
                'lower_utf8',
                static fn (?string $value): string => mb_strtolower($value ?? '', 'UTF-8'),
                1
            );
        }

        if ($isNew || !self::hasSchema($pdo)) {
            self::initializeDatabase($pdo, $rootDir);
        }

        self::$instance = $pdo;
        return self::$instance;
    }

    public static function getDbPath(): string
    {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'komfort_otdyh.sqlite';
    }

    private static function hasSchema(PDO $pdo): bool
    {
        $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'countries'");
        return (bool) $stmt->fetchColumn();
    }

    private static function initializeDatabase(PDO $pdo, string $rootDir): void
    {
        $schemaFile = $rootDir . DIRECTORY_SEPARATOR . 'sql' . DIRECTORY_SEPARATOR . 'schema_sqlite.sql';
        $seedFile = $rootDir . DIRECTORY_SEPARATOR . 'sql' . DIRECTORY_SEPARATOR . 'seed.sql';

        if (!is_readable($schemaFile)) {
            throw new RuntimeException('Файл схемы базы данных не найден: ' . $schemaFile);
        }

        $schemaSql = file_get_contents($schemaFile);
        if ($schemaSql === false) {
            throw new RuntimeException('Не удалось прочитать schema_sqlite.sql');
        }

        $pdo->exec($schemaSql);

        $count = (int) $pdo->query('SELECT COUNT(*) FROM countries')->fetchColumn();
        if ($count === 0 && is_readable($seedFile)) {
            $seedSql = file_get_contents($seedFile);
            if ($seedSql !== false) {
                $pdo->beginTransaction();
                try {
                    $pdo->exec($seedSql);
                    $pdo->commit();
                } catch (\Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $e;
                }
            }
        }
    }
}
