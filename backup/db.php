<?php
// includes/db.php – PDO Database Connection (Singleton)

define('DB_HOST', 'localhost');
define('DB_NAME', 'dorm_system');
define('DB_USER', 'root');        // Change to your DB username
define('DB_PASS', '');            // Change to your DB password
define('DB_CHARSET', 'utf8mb4');

class Database {
    private static ?PDO $instance = null;

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                DB_HOST, DB_NAME, DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                $code = $e->getCode();

                // Map common PDO error codes to friendly messages
                $friendlyMessage = match(true) {
                    $code == 2002 => 'Cannot connect to MySQL. Make sure XAMPP/WAMP is running.',
                    $code == 1049 => 'Database "' . DB_NAME . '" does not exist. Please import database.sql first.',
                    $code == 1045 => 'Wrong MySQL username or password in db.php.',
                    default       => 'Database error (code ' . $code . '): ' . $e->getMessage(),
                };

                error_log('DB Connection Error [' . $code . ']: ' . $e->getMessage());

                header('Content-Type: application/json');
                die(json_encode([
                    'success' => false,
                    'message' => $friendlyMessage,   // Shows specific error in UI
                ]));
            }
        }

        return self::$instance;
    }

    private function __construct() {}
    private function __clone() {}
}