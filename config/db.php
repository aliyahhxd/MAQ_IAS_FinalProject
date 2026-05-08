<?php
// config/db.php — MAQ Database Connection
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'maq_auth');

function getDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        error_log('DB Connection Error: ' . $conn->connect_error);
        die('Database connection failed. Please check your configuration.');
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}
?>