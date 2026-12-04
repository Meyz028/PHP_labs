<?php
declare(strict_types=1);

// Серверна валідація (HTML-атрибут required легко обійти через curl)
function validate_team(array $in): array
{
    $name = trim((string)($in['name'] ?? ''));
    $city = trim((string)($in['city'] ?? ''));
    $errors = [];

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Назва команди обовʼязкова (до 100 символів).';
    }
    if ($city === '' || mb_strlen($city) > 100) {
        $errors[] = 'Місто обовʼязкове (до 100 символів).';
    }
    return [$name, $city, $errors];
}

function int_in(mixed $v, int $min, int $max): ?int
{
    $r = filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    return $r === false ? null : $r;
}
