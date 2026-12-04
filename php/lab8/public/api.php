<?php
// Read-only JSON API: GET api.php?city=Київ
require __DIR__ . '/../src/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

$city = trim((string)($_GET['city'] ?? ''));
$pdo  = db();

if ($city !== '') {
    $st = $pdo->prepare('SELECT id, name, city, points FROM teams WHERE city = :c ORDER BY points DESC');
    $st->execute([':c' => $city]);
} else {
    $st = $pdo->query('SELECT id, name, city, points FROM teams ORDER BY points DESC');
}

echo json_encode($st->fetchAll(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
