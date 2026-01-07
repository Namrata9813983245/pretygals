<?php
// C:\xampp\htdocs\prettygals\config\db.php

function getConnection() {
    static $pdo = null; // Use static to avoid reconnecting on every call

    if ($pdo === null) {
        $host = 'localhost';
        $db   = 'prettygals'; // Your database name
        $user = 'root';      // Your database username
        $pass = '12345678';   // Your database password
        $charset = 'utf8mb4';

        $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw exceptions on errors
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,      // Fetch results as associative arrays
            PDO::ATTR_EMULATE_PREPARES   => false,                 // Use native prepared statements for security
        ];

        try {
            $pdo = new PDO($dsn, $user, $pass, $options);
        } catch (\PDOException $e) {
            // Log the error (do not expose full error details in production)
            error_log("Database connection error: " . $e->getMessage());
            die("Database connection failed. Please try again later.");
        }
    }
    return $pdo;
}
?>