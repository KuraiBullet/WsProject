<?php

declare(strict_types=1);

$databaseHost = getenv('BRYGO_DB_HOST') ?: '127.0.0.1';
$databasePort = getenv('BRYGO_DB_PORT') ?: '3307';
$databaseName = getenv('BRYGO_DB_NAME') ?: 'brygo';
$databaseUser = getenv('BRYGO_DB_USER') ?: 'root';
$databasePassword = getenv('BRYGO_DB_PASSWORD');

if ($databasePassword === false) {
    $databasePassword = '';
}

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $databaseHost,
    $databasePort,
    $databaseName
);

try {
    $pdo = new PDO($dsn, $databaseUser, $databasePassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    error_log(
        sprintf("[%s] Database connection failed: %s\n", date('Y-m-d H:i:s'), $exception->getMessage()),
        3,
        __DIR__ . '/../logs/error.log'
    );

    if (PHP_SAPI !== 'cli') {
        http_response_code(503);
        exit('Brygo is temporarily unavailable. Please try again later.');
    }

    throw new RuntimeException('The application could not connect to the database.', 0, $exception);
}