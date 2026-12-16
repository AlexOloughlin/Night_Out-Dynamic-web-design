<?php
// Night Out - local WAMP database connection.
// Change these values only if your WAMP MySQL credentials differ.
$host = 'localhost';
$dbname = 'night_out';
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    // Log the technical error on the server, rather than showing database details to visitors.
    error_log('Night Out DB error: ' . $e->getMessage());
    http_response_code(500);
    exit('Database connection failed. Check db_connect.php and WAMP/MySQL.');
}
