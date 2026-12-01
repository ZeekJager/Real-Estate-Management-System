<?php
/* Connects to the EthioHomes MySQL database using settings from the environment. */
require_once __DIR__ . '/config.php';

$connection = mysqli_connect(
    env('DB_HOST', 'localhost'),
    env('DB_USER', 'root'),
    env('DB_PASSWORD', ''),
    env('DB_NAME', 'ethiohomes_data_base'),
    (int) env('DB_PORT', '3306')
);

if (mysqli_connect_errno()) {
    error_log('Database connection failed: ' . mysqli_connect_error());
    http_response_code(500);
    exit('Error: Database and Server Connection Failed');
}

mysqli_set_charset($connection, 'utf8mb4');
