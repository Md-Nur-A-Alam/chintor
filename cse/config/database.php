<?php

/*
 * CSE Pathway's own database: the "cse" connection. Host, user and password
 * default to the main connection's; set CSE_DB_DATABASE (and, if they
 * differ, CSE_DB_USERNAME / CSE_DB_PASSWORD) in .env. Tests use an
 * in-memory SQLite database (phpunit.xml).
 */

if (env('CSE_DB_DRIVER', 'mysql') === 'sqlite') {
    return [
        'driver' => 'sqlite',
        'database' => env('CSE_DB_DATABASE', ':memory:'),
        'prefix' => '',
        'foreign_key_constraints' => true,
    ];
}

return [
    'driver' => 'mysql',
    'host' => env('CSE_DB_HOST', env('DB_HOST', '127.0.0.1')),
    'port' => env('CSE_DB_PORT', env('DB_PORT', '3306')),
    'database' => env('CSE_DB_DATABASE', 'cse'),
    'username' => env('CSE_DB_USERNAME', env('DB_USERNAME', 'root')),
    'password' => env('CSE_DB_PASSWORD', env('DB_PASSWORD', '')),
    'unix_socket' => env('DB_SOCKET', ''),
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => '',
    'prefix_indexes' => true,
    'strict' => true,
    'engine' => null,
];
