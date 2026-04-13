<?php
/**
 * includes/db.php
 * PDO Singleton Database Connection
 *
 * Security notes:
 *  - PDO::ATTR_EMULATE_PREPARES = false  → forces real prepared statements (not emulated)
 *  - PDO::ERRMODE_EXCEPTION              → throws PDOException on any DB error
 *  - PDO::ATTR_STRINGIFY_FETCHES = false → preserves native PHP types (int, float)
 *  - Credentials never appear in query strings
 */

declare(strict_types=1);

// ── Database credentials ──────────────────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_NAME',    'dorm_system');
define('DB_USER',    'root');   // ← change to your MySQL username
define('DB_PASS',    '');       // ← change to your MySQL password
define('DB_CHARSET', 'utf8mb4');

/**
 * Database — PDO Singleton
 *
 * Usage:
 *   $pdo = Database::getConnection();
 *   $stmt = $pdo->prepare('SELECT * FROM rooms WHERE id = ?');
 *   $stmt->execute([$id]);
 */
final class Database
{
    private static ?PDO $instance = null;

    /**
     * Returns the single shared PDO instance.
     * Creates the connection on first call; reuses it on subsequent calls.
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                DB_HOST,
                DB_NAME,
                DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // throw on error
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // assoc arrays
                PDO::ATTR_EMULATE_PREPARES   => false,                   // real prepared stmts
                PDO::ATTR_STRINGIFY_FETCHES  => false,                   // keep native types
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                // Map common MySQL error codes to friendly messages
                $code = (int) $e->getCode();
                $friendly = match (true) {
                    $code === 2002 => 'MySQL is not running. Start XAMPP/WAMP and try again.',
                    $code === 1049 => 'Database "' . DB_NAME . '" does not exist. Please import database.sql.',
                    $code === 1045 => 'Wrong MySQL credentials. Check DB_USER and DB_PASS in includes/db.php.',
                    default        => 'Database error [' . $code . ']: ' . $e->getMessage(),
                };

                // Log real error server-side; send friendly message to client
                error_log('[DormTrack] DB Connection Error [' . $code . ']: ' . $e->getMessage());

                header('Content-Type: application/json');
                die(json_encode(['success' => false, 'message' => $friendly]));
            }
        }

        return self::$instance;
    }

    // Prevent direct instantiation and cloning (Singleton pattern)
    private function __construct() {}
    private function __clone()    {}
}
