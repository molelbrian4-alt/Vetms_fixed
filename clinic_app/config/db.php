<?php
// ============================================================
// config/db.php — Database connection (PDO)
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'vet_db');
define('DB_USER', 'root');       // Change to your MySQL username
define('DB_PASS', '');           // Change to your MySQL password
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a PDO connection instance.
 * Uses a static variable so the connection is created only once (singleton-lite).
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // In production, log this instead of echoing
            die('<p style="color:red;font-family:sans-serif;">
                    Database connection failed: ' . htmlspecialchars($e->getMessage()) . '
                 </p>');
        }
    }

    return $pdo;
}
