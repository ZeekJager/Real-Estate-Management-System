<?php
/* Connects to the EthioHomes MySQL database using settings from the environment. */
require_once __DIR__ . '/config.php';

/**
 * Opens the database connection. Hosted MySQL services (TiDB Cloud, Aiven,
 * PlanetScale-style hosts) require TLS: set DB_SSL=true. The server
 * certificate is checked against DB_SSL_CA (a file path), DB_SSL_CA_PEM (the
 * certificate itself, handy on hosts without file uploads) or the system CA
 * bundle. DB_SSL_VERIFY=false skips the check (local testing only).
 */
function open_database_connection(): mysqli
{
    $connection = mysqli_init();
    $flags = 0;

    if (filter_var(env('DB_SSL', 'false'), FILTER_VALIDATE_BOOLEAN)) {
        $ca = env('DB_SSL_CA');
        $pem = env('DB_SSL_CA_PEM');
        if (!$ca && $pem) {
            $ca = sys_get_temp_dir() . '/ethiohomes-db-ca-' . md5($pem) . '.pem';
            if (!is_file($ca)) {
                file_put_contents($ca, str_replace('\n', "\n", $pem));
            }
        }
        $ca = $ca ?: '/etc/ssl/certs/ca-certificates.crt';
        mysqli_ssl_set($connection, null, null, $ca, null, null);

        $verify = filter_var(env('DB_SSL_VERIFY', 'true'), FILTER_VALIDATE_BOOLEAN);
        $flags = MYSQLI_CLIENT_SSL | ($verify ? 0 : MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT);
    }

    mysqli_real_connect(
        $connection,
        env('DB_HOST', 'localhost'),
        env('DB_USER', 'root'),
        env('DB_PASSWORD', ''),
        env('DB_NAME', 'ethiohomes_data_base'),
        (int) env('DB_PORT', '3306'),
        null,
        $flags
    );
    mysqli_set_charset($connection, 'utf8mb4');
    return $connection;
}

try {
    $connection = open_database_connection();
} catch (mysqli_sql_exception $exception) {
    error_log('Database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Error: Database and Server Connection Failed');
}
