<?php
// ---- AutoFlow configuration -------------------------------------------
// If you put the project in a different folder name, change BASE_URL.
define('BASE_URL', '/AutoFlow');
define('DB_HOST', 'localhost');
define('DB_NAME', 'autoflow');
define('DB_USER', 'root');
define('DB_PASS', '');      // XAMPP default root password is empty

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die('Database connection failed. Make sure MySQL is running in XAMPP, that autoflow.sql has been imported, and that config/database.php has the right settings.');
}
