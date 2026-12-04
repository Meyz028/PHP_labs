<?php
require __DIR__ . '/../src/bootstrap.php';
require_post();
csrf_check();
require_admin();

$id = int_in($_POST['id'] ?? null, 1, PHP_INT_MAX);
if ($id === null) {
    http_response_code(400);
    die('Некоректні дані');
}

$pdo = db();
$pdo->beginTransaction();
$pdo->prepare('DELETE FROM matches WHERE home_team_id = :id OR away_team_id = :id2')
    ->execute([':id' => $id, ':id2' => $id]);
$pdo->prepare('DELETE FROM teams WHERE id = :id')->execute([':id' => $id]);
$pdo->commit();

flash('Команду видалено.');
redirect('index.php');
