<?php
function databasePath(): string {
    $settings = require dirname(__DIR__) . '/sqlite-config.php';
    return $settings['database_path'];
}
function openSqlite(): PDO {
    $connection = new PDO('sqlite:' . databasePath(), null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $connection->exec('PRAGMA foreign_keys = ON');
    $connection->exec('PRAGMA busy_timeout = 5000');
    return $connection;
}
function db(): PDO {
    static $connection = null;
    if ($connection instanceof PDO) return $connection;
    // Only setup-db.php creates the file; normal pages must not create an empty DB.
    if (!is_file(databasePath())) throw new RuntimeException('Run setup-db.php first.');
    $connection = openSqlite();
    return $connection;
}
