<?php
/**
 * GraamSetu — Database Connection Manager
 *
 * Provides a PDO singleton connection using configuration loaded from .env/app.php.
 * Configured with strict error reporting, associative fetching, and disabled emulation.
 */

declare(strict_types=1);

class Database
{
    private static ?PDO $instance = null;

    private static function requireDbEnv(string $key): string
    {
        if (getenv('DB_USER') === false && !isset($_ENV['DB_USER'])) {
            require_once __DIR__ . '/app.php';
        }
        $val = getenv($key);
        if ($val === false || trim((string) $val) === '') {
            $val = $_ENV[$key] ?? '';
        }
        if (trim((string) $val) === '') {
            throw new RuntimeException("Database configuration error: Required .env variable {$key} is missing or empty.");
        }
        return (string) $val;
    }

    /**
     * Retrieve the singleton PDO instance.
     *
     * @return PDO
     * @throws PDOException|RuntimeException If configuration is missing or connection fails.
     */
    public static function getConnection(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $host   = self::requireDbEnv('DB_HOST');
        $port   = self::requireDbEnv('DB_PORT');
        $dbName = self::requireDbEnv('DB_NAME');
        $user   = self::requireDbEnv('DB_USER');
        $pass   = self::requireDbEnv('DB_PASS');

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $dbName);

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ];

        try {
            self::$instance = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $e) {
            error_log('[GraamSetu DB Error] Connection failed: ' . $e->getMessage());
            throw $e;
        }

        return self::$instance;
    }

    /**
     * Get a PDO connection without selecting a database (for setup/migration tasks).
     */
    public static function getRawConnection(): PDO
    {
        $host = self::requireDbEnv('DB_HOST');
        $port = self::requireDbEnv('DB_PORT');
        $user = self::requireDbEnv('DB_USER');
        $pass = self::requireDbEnv('DB_PASS');

        $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host, $port);
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        return new PDO($dsn, $user, $pass, $options);
    }
}

return Database::class;
