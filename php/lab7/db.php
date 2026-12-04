<?php
// Підключення до БД + лічильник SQL-запитів (Крок 3)
class CountingStatement extends PDOStatement
{
    protected function __construct() {}
    public function execute(?array $params = null): bool
    {
        CountingPDO::$count++;
        return parent::execute($params);
    }
}

class CountingPDO extends PDO
{
    public static int $count = 0;

    #[\ReturnTypeWillChange]
    public function query($query, $fetchMode = null, ...$args)
    {
        self::$count++;
        return $fetchMode === null
            ? parent::query($query)
            : parent::query($query, $fetchMode, ...$args);
    }
}

function getPdo(): CountingPDO
{
    $pdo = new CountingPDO('mysql:host=localhost;dbname=sports_league;charset=utf8mb4', 'lab', 'lab', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_STATEMENT_CLASS    => [CountingStatement::class],
    ]);
    return $pdo;
}
