<?php
// Налаштування застосунку.
// За замовчуванням використовується SQLite (нічого встановлювати не треба).
// Для MySQL змініть 'driver' на 'mysql' і заповніть параметри нижче.
return [
    'driver' => 'sqlite',                       // 'sqlite' або 'mysql'
    'sqlite_path' => __DIR__ . '/../data/league.sqlite',
    'mysql' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'dbname'  => 'sports_league',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    // Початковий адміністратор (створюється при першому запуску)
    'admin_user' => 'admin',
    'admin_pass' => 'admin123',
    'error_log'  => __DIR__ . '/../data/error.log',
];
