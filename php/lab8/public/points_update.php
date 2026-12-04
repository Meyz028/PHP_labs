<?php
// updatePoints: тільки POST + CSRF-токен + права адміністратора
require __DIR__ . '/../src/bootstrap.php';
require_post();
csrf_check();
require_admin();

$teamId = int_in($_POST['team_id'] ?? null, 1, PHP_INT_MAX);
$points = int_in($_POST['points'] ?? null, 1, 1000);

if ($teamId === null || $points === null) {
    http_response_code(400);
    die('Некоректні дані: очки мають бути цілим числом від 1 до 1000');
}

$st = db()->prepare('UPDATE teams SET points = points + :p WHERE id = :id');
$st->execute([':p' => $points, ':id' => $teamId]);

if ($st->rowCount() === 0) {
    http_response_code(404);
    die('Команду не знайдено');
}

flash("Нараховано очок: $points");
redirect('index.php');
