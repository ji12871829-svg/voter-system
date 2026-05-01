<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'voter_system');

define('SITE_NAME', 'Voter Registration System');
define('APP_URL', 'http://localhost/voter-system');

// Fix: Set PHP timezone to Nairobi so date() matches MySQL NOW()
date_default_timezone_set('Africa/Nairobi');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
    // Fix: Set MySQL session timezone to match PHP
    $conn->query("SET time_zone = '+03:00'");
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    die('Database connection failed. Please start MySQL and import database.sql.');
}