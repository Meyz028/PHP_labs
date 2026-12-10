<?php
// API спортивної ліги, ресурс teams.
// db.php і TeamRepository.php беремо з практикуму 4, вони лежать поруч.

// щоб випадковий warning не псував JSON
ini_set('display_errors', '0');

header('Content-Type: application/json; charset=utf-8');

const POINTS_BY_RESULT = ['win' => 3, 'draw' => 1, 'loss' => 0];

// більше за це MySQL в INT не покладе
const MAX_INT = 2147483647;

function respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function ok(int $status, $data): void
{
    respond($status, ['success' => true, 'data' => $data]);
}

function fail(int $status, string $message): void
{
    respond($status, ['success' => false, 'error' => $message]);
}

// беремо тіло запиту: спочатку пробуємо як JSON, інакше це звичайна форма
function getInput(): array
{
    $raw = file_get_contents('php://input');
    if ($raw !== false && trim($raw) !== '') {
        $json = json_decode($raw, true);
        if (is_array($json)) {
            return $json;
        }
        if (!$_POST) {
            fail(400, 'Некоректний JSON у тілі запиту');
        }
    }
    return $_POST;
}

// дістає текстове поле. Якщо прислали масив, то одразу 400,
// бо (string) від масиву дає "Array" і ще й warning
function inputString(array $in, string $key): string
{
    $value = $in[$key] ?? null;
    if ($value === null) {
        return '';
    }
    if (!is_string($value) && !is_int($value) && !is_float($value)) {
        fail(400, "Поле $key має бути рядком");
    }
    return trim((string) $value);
}

// чи це ціле число від $min до $max
// (true/false і масиви відсіюємо окремо, filter_var їх чомусь пропускає)
function isIntInRange($value, int $min, int $max): bool
{
    if ($value === null || is_bool($value) || is_array($value)) {
        return false;
    }
    return filter_var($value, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => $min, 'max_range' => $max]]) !== false;
}

function isNonNegativeInt($value): bool
{
    return isIntInRange($value, 0, MAX_INT);
}

function isPositiveInt($value): bool
{
    return isIntInRange($value, 1, MAX_INT);
}

// ---------- обробники ----------

function listTeams(TeamRepository $repo): void
{
    ok(200, $repo->standings());
}

function getTeam(TeamRepository $repo, $id): void
{
    if (!isPositiveInt($id)) {
        fail(400, 'Параметр id має бути додатним цілим числом');
    }
    $team = $repo->find((int) $id);
    if (!$team) {
        fail(404, "Команду з id=$id не знайдено");
    }
    ok(200, $team);
}

function createTeam(TeamRepository $repo): void
{
    $in = getInput();

    $name   = inputString($in, 'name');
    $city   = inputString($in, 'city');
    $points = $in['points'] ?? 0;

    if ($name === '') {
        fail(400, 'Поле name обов\'язкове');
    }
    if (mb_strlen($name) > 100) {
        fail(400, 'Поле name не може бути довшим за 100 символів');
    }
    if ($city === '') {
        fail(400, 'Поле city обов\'язкове');
    }
    if (mb_strlen($city) > 100) {
        fail(400, 'Поле city не може бути довшим за 100 символів');
    }
    if (!isNonNegativeInt($points)) {
        fail(400, 'Поле points має бути цілим числом від 0 до ' . MAX_INT);
    }

    $id = $repo->addTeam($name, $city, (int) $points);
    ok(201, $repo->find($id));
}

// нараховуємо очки за матч: перемога 3, нічия 1, поразка 0
function addPoints(TeamRepository $repo): void
{
    $in = getInput();

    $id     = $in['id'] ?? null;
    $result = strtolower(inputString($in, 'result'));

    if (!isPositiveInt($id)) {
        fail(400, 'Поле id обов\'язкове і має бути додатним цілим числом');
    }
    if (!array_key_exists($result, POINTS_BY_RESULT)) {
        fail(400, 'Поле result має бути одним зі значень: win, draw, loss');
    }

    $team = $repo->find((int) $id);
    if (!$team) {
        fail(404, "Команду з id=$id не знайдено");
    }

    $added = POINTS_BY_RESULT[$result];

    // якщо після додавання вийдемо за INT, база впаде з помилкою
    if ((int) $team['points'] + $added > MAX_INT) {
        fail(400, 'Кількість очок команди перевищить допустиме значення');
    }
    $repo->updatePoints((int) $id, (int) $team['points'] + $added);

    $team = $repo->find((int) $id);
    $team['added'] = $added;
    ok(200, $team);
}

// ---------- маршрутизація ----------

$method   = $_SERVER['REQUEST_METHOD'];
$resource = $_GET['resource'] ?? null;
$id       = $_GET['id'] ?? null;
$action   = $_GET['action'] ?? null;

try {
    $pdo = require_once __DIR__ . '/db.php';
    require_once __DIR__ . '/TeamRepository.php';
    $repo = new TeamRepository($pdo);

    if ($resource !== 'teams') {
        fail(404, 'Невідомий ресурс');
    }

    if ($method === 'GET') {
        if ($id === null) {
            listTeams($repo);
        }
        getTeam($repo, $id);
    } elseif ($method === 'POST') {
        if ($action === null) {
            createTeam($repo);
        } elseif ($action === 'addPoints') {
            addPoints($repo);
        } else {
            fail(400, 'Невідома дія action. Підтримується: addPoints');
        }
    } else {
        header('Allow: GET, POST');
        fail(405, "Метод $method не підтримується для ресурсу teams");
    }
} catch (PDOException $e) {
    fail(500, 'Помилка бази даних. Перевірте db.php і чи імпортовано schema.sql');
}
