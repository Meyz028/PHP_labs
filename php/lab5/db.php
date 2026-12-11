<?php
// Підключення до БД. Використання: $pdo = require_once 'db.php';
// Усі помилки віддаються клієнту як JSON без шляхів і стеку.

ini_set('display_errors', '0');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

const MAX_NAME_LEN = 100;
const MAX_CITY_LEN = 100;
const MAX_QUERY_LEN = 100;
const MAX_POINTS = 100000;

function json_fail(int $code, string $message): void
{
    http_response_code($code);
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

// Будь-який необроблений виняток -> JSON 500 (деталі лише в лог)
set_exception_handler(function (Throwable $e) {
    error_log($e);
    json_fail(500, 'Внутрішня помилка сервера');
});

// Повертає обрізаний рядок або null, якщо значення не є рядком (масив, число тощо)
function read_string(array $src, string $key, int $max, bool $required = true): ?string
{
    $value = $src[$key] ?? '';
    if (!is_string($value)) {
        json_fail(422, "Поле «{$key}» має бути рядком");
    }
    $value = trim($value);
    if ($required && $value === '') {
        json_fail(422, "Поле «{$key}» обов'язкове");
    }
    if (mb_strlen($value) > $max) {
        json_fail(422, "Поле «{$key}» задовге (максимум {$max} символів)");
    }
    return $value;
}

// Ціле число 0..MAX_POINTS (приймає int або рядок із цифр)
function read_points(array $src, string $key = 'points'): int
{
    $value = $src[$key] ?? null;
    if (is_string($value) && preg_match('/^\d{1,9}$/', $value)) {
        $value = (int)$value;
    }
    if (!is_int($value) || $value < 0 || $value > MAX_POINTS) {
        json_fail(422, 'Очки мають бути цілим числом від 0 до ' . MAX_POINTS);
    }
    return $value;
}

// JSON-тіло або звичайна форма
function read_input(): array
{
    $input = json_decode(file_get_contents('php://input'), true);
    return is_array($input) ? $input : $_POST;
}

try {
    $pdo = new PDO('mysql:host=localhost;dbname=practicum4;charset=utf8mb4', 'root', 'root', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    json_fail(500, 'Помилка підключення до бази даних');
}

return $pdo;
