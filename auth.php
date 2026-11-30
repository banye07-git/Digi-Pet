<?php
require_once __DIR__ . '/database.php';

// Connect to MySQL and create the users table if this is a new installation.
function getUsersDatabase(): PDO
{
    $database = connectDatabase();

    try {
        $database->exec(
            'CREATE TABLE IF NOT EXISTS users (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) NOT NULL,
                email VARCHAR(254) NOT NULL,
                password VARCHAR(255) NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_users_username (username),
                UNIQUE KEY uq_users_email (email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
    } catch (PDOException $error) {
        error_log('Digi-Pet users table error: ' . $error->getMessage());
        throw new RuntimeException('Could not initialize the users table.', 0, $error);
    }

    return $database;
}
