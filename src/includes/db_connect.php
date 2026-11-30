<?php
/**
 * Database connection (MySQLi).
 *
 * BEFORE (XAMPP):  mysqli_connect("localhost", "root", "", "ReClaim");
 * NOW (Docker):    the values come from ENVIRONMENT VARIABLES set in
 *                  docker-compose.yml / .env, so the same code runs on any
 *                  computer without editing this file.
 */

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);   // throw exceptions on SQL errors

$dbHost = getenv('DB_HOST') ?: 'db';          // "db" = the MySQL service name in docker-compose.yml
$dbPort = (int) (getenv('DB_PORT') ?: 3306);
$dbName = getenv('DB_NAME') ?: 'reclaim';
$dbUser = getenv('DB_USER') ?: 'reclaim';
$dbPass = getenv('DB_PASSWORD') ?: '';

try {
    $conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(503);
    error_log('DB connection failed: ' . $e->getMessage());
    exit('<div style="font-family:sans-serif;max-width:520px;margin:80px auto;text-align:center">'
       . '<h2>ReClaim can\'t reach the database yet.</h2>'
       . '<p>If you just started the containers, MySQL may still be starting. Wait a few seconds and refresh.</p></div>');
}
