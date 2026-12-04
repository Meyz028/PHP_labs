<?php
// Запуск: php seed.php  — створює БД і 5000 команд у 50 містах (щоб різниця була помітною)
$pdo = new PDO('mysql:host=localhost;charset=utf8mb4', 'lab', 'lab', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE DATABASE IF NOT EXISTS sports_league CHARACTER SET utf8mb4');
$pdo->exec('USE sports_league');
$pdo->exec('DROP TABLE IF EXISTS teams');
$pdo->exec('CREATE TABLE teams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    city VARCHAR(100) NOT NULL,
    points INT NOT NULL DEFAULT 0
)');
$cities = [];
for ($i = 1; $i <= 50; $i++) { $cities[] = "Місто $i"; }
$stmt = $pdo->prepare('INSERT INTO teams (name, city, points) VALUES (?, ?, ?)');
$pdo->beginTransaction();
for ($i = 1; $i <= 5000; $i++) {
    $stmt->execute(["Команда $i", $cities[array_rand($cities)], random_int(0, 90)]);
}
$pdo->commit();
echo "Готово: 5000 команд\n";
