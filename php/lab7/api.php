<?php
declare(strict_types=1);
ini_set('display_errors', '0');          // жодних Warning/Notice у відповіді
require __DIR__ . '/db.php';
require __DIR__ . '/cache.php';

header('Content-Type: application/json; charset=utf-8');

$start = microtime(true);

// ---------- Валідація вхідних параметрів (mode[]=x, resource[]=x → 400) ----------
$resource = $_GET['resource'] ?? 'teams';
$mode     = $_GET['mode'] ?? 'fast';     // slow | fast | cached
$city     = $_GET['city'] ?? null;       // фільтр варіанта 20

if (!is_string($resource) || !is_string($mode)
    || ($city !== null && (!is_string($city) || mb_strlen($city) > 100))
    || !in_array($mode, ['slow', 'fast', 'cached'], true)) {
    http_response_code(400);
    echo json_encode(['error' => 'bad request'], JSON_UNESCAPED_UNICODE);
    exit;
}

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

// ---------- Фільтр варіанта 20: WHERE city = ... (тут працює індекс) ----------
function listTeamsByCity(PDO $pdo, string $city): array
{
    $stmt = $pdo->prepare('SELECT id, name, city, points FROM teams WHERE city = :city');
    $stmt->execute([':city' => $city]);
    $teams = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT ROUND(AVG(points), 2) FROM teams WHERE city = :city');
    $stmt->execute([':city' => $city]);
    $avg = (float) $stmt->fetchColumn();

    foreach ($teams as &$team) {
        $team['city_avg_points'] = $avg;
    }
    unset($team);
    return $teams;
}

// ---------- Білий список міст: обмежує кількість ключів кешу ----------
function knownCities(PDO $pdo): array
{
    return cached('cities', 60, fn() =>
        $pdo->query('SELECT DISTINCT city FROM teams')->fetchAll(PDO::FETCH_COLUMN)
    );
}

// ---------- Кешований «важкий» запит (Крок 6) ----------
function standings(PDO $pdo): array
{
    return cached('standings', 60, fn() =>
        $pdo->query('SELECT id, name, city, points FROM teams ORDER BY points DESC, name ASC LIMIT 100')->fetchAll()
    );
}

try {
    $pdo = getPdo();                                  // підключення тепер усередині try

    if ($city !== null && !in_array($city, knownCities($pdo), true)) {
        http_response_code(404);                      // невідоме місто: ні запиту, ні файлу кешу
        $data = ['error' => 'unknown city'];
    } elseif ($resource === 'teams') {
        $producer = fn() => $city !== null ? listTeamsByCity($pdo, $city) : listTeamsFast($pdo);
        $data = match ($mode) {
            'slow'   => $city !== null ? listTeamsByCity($pdo, $city) : listTeamsSlow($pdo),
            'cached' => cached('teams_' . ($city ?? 'all'), 60, $producer),
            'fast'   => $producer(),
        };
    } elseif ($resource === 'standings') {
        $data = standings($pdo);
    } elseif ($resource === 'addPoints' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = $_POST['id'] ?? null;
        $p  = $_POST['points'] ?? null;
        if (!is_string($id) || !preg_match('/^\d{1,9}$/', $id) || (int) $id < 1
            || !is_string($p) || !preg_match('/^-?\d{1,6}$/', $p)) {
            http_response_code(422);
            $data = ['error' => 'invalid id or points'];
        } else {
            $stmt = $pdo->prepare('UPDATE teams SET points = GREATEST(points + :p, 0) WHERE id = :id');
            $stmt->execute([':p' => (int) $p, ':id' => (int) $id]);

            $stmt = $pdo->prepare('SELECT 1 FROM teams WHERE id = :id');
            $stmt->execute([':id' => (int) $id]);
            if ($stmt->fetchColumn() === false) {
                http_response_code(404);
                $data = ['error' => 'team not found'];
            } else {
                clearCache();                         // явна інвалідація після зміни даних
                $data = ['ok' => true];
            }
        }
    } else {
        http_response_code(404);
        $data = ['error' => 'unknown resource'];
    }
} catch (Throwable $e) {
    error_log('[api] ' . $e);                         // деталі — лише в лог
    http_response_code(500);
    $data = ['error' => 'internal error'];            // клієнту — JSON, а не порожнє тіло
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
