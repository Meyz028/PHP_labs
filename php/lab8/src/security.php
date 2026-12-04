<?php
declare(strict_types=1);

$config = require __DIR__ . '/config.php';

// ---- Крок 6: помилки не показуємо користувачу, пишемо в лог ----
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', $config['error_log']);

set_exception_handler(function (Throwable $ex): void {
    error_log($ex::class . ': ' . $ex->getMessage() . "\n" . $ex->getTraceAsString());
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo 'Сталася помилка. Спробуйте пізніше.';
});

// ---- Сесія з безпечними параметрами cookie ----
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// ---- XSS: екранування виводу ----
function e(mixed $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ---- CSRF ----
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf_token'] ?? '', $sent)) {
        http_response_code(403);
        die('Недійсний CSRF-токен');
    }
}

// ---- Метод запиту ----
function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        die('Метод не дозволено: потрібен POST');
    }
}

// ---- Авторизація ----
function is_admin(): bool
{
    return !empty($_SESSION['is_admin']);
}

function require_admin(): void
{
    if (!is_admin()) {
        http_response_code(403);
        die('Недостатньо прав. Увійдіть як адміністратор.');
    }
}

// ---- Flash-повідомлення ----
function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function take_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}
