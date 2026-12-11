<?php
$pdo = require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_fail(405, 'Дозволено лише POST');
}

$input  = read_input();
$points = read_points($input);

$id = $input['id'] ?? null;
if (is_string($id) && preg_match('/^\d{1,9}$/', $id)) {
    $id = (int)$id;
}
if (!is_int($id) || $id < 1) {
    json_fail(422, 'Некоректний id команди');
}

try {
    $stmt = $pdo->prepare('UPDATE teams SET points = :points WHERE id = :id');
    $stmt->execute(['points' => $points, 'id' => $id]);

    // rowCount() == 0 і коли команди немає, і коли значення не змінилось, тому перевіряємо окремо
    $stmt = $pdo->prepare('SELECT id, name, city, points FROM teams WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $team = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$team) {
        json_fail(404, 'Команду не знайдено');
    }
    echo json_encode($team, JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log($e->getMessage());
    json_fail(500, 'Помилка бази даних');
}
