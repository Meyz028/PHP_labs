<?php
declare(strict_types=1);
require __DIR__ . '/db.php';
require __DIR__ . '/cache.php';

header('Content-Type: application/json; charset=utf-8');

$start = microtime(true);
$pdo   = getPdo();

// ---------- БУЛО (Крок 1–3): N+1 ----------
function listTeamsSlow(PDO $pdo): array
{
    $teams = $pdo->query('SELECT id, name, city, points FROM teams')->fetchAll();
    foreach ($teams as &$team) {
        $stmt = $pdo->prepare('SELECT AVG(points) FROM teams WHERE city = :city');
        $stmt->execute([':city' => $team['city']]);
        $team['city_avg_points'] = round((float) $stmt->fetchColumn(), 2);
    }
    unset($team);
    return $teams;
}

// ---------- СТАЛО (Крок 5): один GROUP BY ----------
function listTeamsFast(PDO $pdo): array
{
    $teams = $pdo->query('SELECT id, name, city, points FROM teams')->fetchAll();
    $avg = $pdo->query('SELECT city, ROUND(AVG(points), 2) FROM teams GROUP BY city')
               ->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach ($teams as &$team) {
        $team['city_avg_points'] = (float) $avg[$team['city']];
    }
    unset($team);
    return $teams;
}

// ---------- Кешований «важкий» запит (Крок 6) ----------
function standings(PDO $pdo): array
{
    return cached('standings', 60, fn() =>
        $pdo->query('SELECT id, name, city, points FROM teams ORDER BY points DESC, name ASC LIMIT 100')->fetchAll()
    );
}

$resource = $_GET['resource'] ?? 'teams';
$mode     = $_GET['mode'] ?? 'fast';   // slow | fast | cached

try {
    if ($resource === 'teams') {
        $data = match ($mode) {
            'slow'   => listTeamsSlow($pdo),
            'cached' => cached('teams_list', 60, fn() => listTeamsFast($pdo)),
            default  => listTeamsFast($pdo),
        };
    } elseif ($resource === 'standings') {
        $data = standings($pdo);
    } elseif ($resource === 'addPoints' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $stmt = $pdo->prepare('UPDATE teams SET points = points + :p WHERE id = :id');
        $stmt->execute([':p' => (int) ($_POST['points'] ?? 0), ':id' => (int) ($_POST['id'] ?? 0)]);
        clearCache();                  // явна інвалідація
        $data = ['ok' => true];
    } else {
        http_response_code(404);
        $data = ['error' => 'unknown resource'];
    }
} catch (Throwable $e) {
    http_response_code(500);
    $data = ['error' => $e->getMessage()];
}

// ---------- Профайлінг (Крок 1, 3) ----------
$elapsed = (microtime(true) - $start) * 1000;
$peak    = memory_get_peak_usage(true) / 1024 / 1024;
header(sprintf('X-Time-Ms: %.2f', $elapsed));
header(sprintf('X-Peak-Memory-MB: %.2f', $peak));
header('X-Sql-Queries: ' . CountingPDO::$count);
error_log(sprintf('[%s/%s] Час: %.2f мс, пам\'ять: %.2f МБ, SQL-запитів: %d',
    $resource, $mode, $elapsed, $peak, CountingPDO::$count));

echo json_encode($data, JSON_UNESCAPED_UNICODE);
