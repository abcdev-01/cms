<?php
// includes/connection.php
// PDO connection to PostgreSQL.
// Every other file in the project does:
//   require_once __DIR__ . '/includes/connection.php';
// and then uses $pdo.

$db_host = 'localhost';
$db_port = '5432';
$db_name = 'YOUR_DATABASE_NAME';      // <-- change me
$db_user = 'postgres';                // <-- change me
$db_pass = 'YOUR_PASSWORD';           // <-- change me

try {
    $pdo = new PDO(
        "pgsql:host=$db_host;port=$db_port;dbname=$db_name",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}