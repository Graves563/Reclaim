<?php
/** Health check for Docker's HEALTHCHECK: 200 "OK" when PHP + MySQL work. */
require __DIR__ . '/includes/db_connect.php';
header('Content-Type: text/plain');
$conn->query('SELECT 1');
echo 'OK';
