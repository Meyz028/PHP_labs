<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $cfg = require __DIR__ . '/config.php';

    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    if ($cfg['driver'] === 'mysql') {
        $m = $cfg['mysql'];
        $dsn = "mysql:host={$m['host']};port={$m['port']};dbname={$m['dbname']};charset={$m['charset']}";
        $pdo = new PDO($dsn, $m['user'], $m['pass'], $opts);
    } else {
        $pdo = new PDO('sqlite:' . $cfg['sqlite_path'], null, null, $opts);
        $pdo->exec('PRAGMA foreign_keys = ON');
    }

    init_schema($pdo, $cfg);
    return $pdo;
}

function init_schema(PDO $pdo, array $cfg): void
{
    $mysql = $cfg['driver'] === 'mysql';
    $pk    = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $tail  = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id $pk,
        username VARCHAR(50) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL
    )$tail");

    $pdo->exec("CREATE TABLE IF NOT EXISTS teams (
        id $pk,
        name VARCHAR(100) NOT NULL,
        city VARCHAR(100) NOT NULL,
        points INT NOT NULL DEFAULT 0
    )$tail");

    $pdo->exec("CREATE TABLE IF NOT EXISTS matches (
        id $pk,
        home_team_id INT NOT NULL,
        away_team_id INT NOT NULL,
        home_score INT NOT NULL,
        away_score INT NOT NULL,
        played_at VARCHAR(10) NOT NULL
    )$tail");

    // Початкові дані (тільки якщо таблиці порожні)
    if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
        $st = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (:u, :h)');
        $st->execute([
            ':u' => $cfg['admin_user'],
            ':h' => password_hash($cfg['admin_pass'], PASSWORD_DEFAULT),
        ]);
    }
    if ((int)$pdo->query('SELECT COUNT(*) FROM teams')->fetchColumn() === 0) {
        $st = $pdo->prepare('INSERT INTO teams (name, city, points) VALUES (:n, :c, :p)');
        foreach ([
            ['Динамо', 'Київ', 24], ['Шахтар', 'Донецьк', 22], ['Карпати', 'Львів', 15],
            ['Ворскла', 'Полтава', 12], ['Верес', 'Рівне', 9], ['Зоря', 'Луганськ', 11],
            ['Волинь', 'Луцьк', 13],
        ] as [$n, $c, $p]) {
            $st->execute([':n' => $n, ':c' => $c, ':p' => $p]);
        }
    }
}
