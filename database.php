<?php
mysqli_report(MYSQLI_REPORT_OFF);
$requestHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$requestHost = preg_replace('/:\\d+$/', '', $requestHost);
$isLocalRequest = in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true);
$env = [
    'host' => getenv('DB_HOST'),
    'user' => getenv('DB_USER'),
    'pass' => getenv('DB_PASS'),
    'name' => getenv('DB_NAME'),
    'port' => getenv('DB_PORT'),
];

if ($isLocalRequest) {
    $host = $env['host'] ?: '127.0.0.1';
    $username = $env['user'] ?: 'root';
    $password = $env['pass'] !== false ? $env['pass'] : '';
    $database = $env['name'] ?: 'store_price_ledger_db';
    $port = (int)($env['port'] ?: 3306);
} else {
    if (in_array(false, $env, true) || in_array('', $env, true)) {
        error_log('Database configuration is incomplete for a non-local request.');
        http_response_code(500);
        exit('The application database is not configured.');
    }
    $host = $env['host'];
    $username = $env['user'];
    $password = $env['pass'];
    $database = $env['name'];
    $port = filter_var($env['port'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
    if ($port === false) {
        error_log('Database port configuration is invalid.');
        http_response_code(500);
        exit('The application database is not configured.');
    }
}

$conn = @new mysqli($host, $username, $password, $database, $port);

if ($conn->connect_errno) {
    error_log('Database connection failed (' . $conn->connect_errno . '): ' . $conn->connect_error);
    http_response_code(500);
    exit('The application database is currently unavailable.');
}
$conn->set_charset('utf8mb4');
