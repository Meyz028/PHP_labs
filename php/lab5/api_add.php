<?php
$pdo = require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_fail(405, 'Дозволено лише POST');
}

$input  = read_input();
$name   = read_string($input, 'name', MAX_NAME_LEN);
$city   = read_string($input, 'city', MAX_CITY_LEN);
$points = read_points($input);

try {
    $stmt = $pdo->prepare('INSERT INTO teams (name, city, points) VALUES (:name, :city, :points)');
    $stmt->execute(['name' => $name, 'city' => $city, 'points' => $points]);

    http_response_code(201);
    echo json_encode([
        'id'     => (int)$pdo->lastInsertId(),
        'name'   => $name,
        'city'   => $city,
        'points' => $points,
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log($e->getMessage());
    json_fail(500, 'Помилка бази даних');
}
