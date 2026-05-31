<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'coffeeshop_db');
define('DB_USER', 'root');
define('DB_PASS', '');

function db_connect(): mysqli
{
    static $connection = null;

    if ($connection instanceof mysqli) {
        return $connection;
    }

    $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, (int) DB_PORT);
    $connection->set_charset('utf8mb4');

    return $connection;
}

function db_escape(string $value): string
{
    return mysqli_real_escape_string(db_connect(), $value);
}

function db_fetch_all(string $sql): array
{
    $result = db_connect()->query($sql);

    return $result->fetch_all(MYSQLI_ASSOC);
}

function db_fetch_one(string $sql): ?array
{
    $result = db_connect()->query($sql);
    $row = $result->fetch_assoc();

    return $row ?: null;
}

function db_prepare_and_execute(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $stmt = db_connect()->prepare($sql);

    if ($types !== '' && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();

    return $stmt;
}
