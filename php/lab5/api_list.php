<?php
$pdo = require_once 'db.php';

$q = read_string($_GET, 'q', MAX_QUERY_LEN, false);

try {
    if ($q !== '') {
        // екрануємо спецсимволи LIKE, щоб "%" і "_" шукалися буквально
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $stmt = $pdo->prepare(
            'SELECT id, name, city, points FROM teams
             WHERE city LIKE :q
             ORDER BY points DESC, name ASC'
        );
        $stmt->execute(['q' => $like]);
    } else {
        $stmt = $pdo->query(
            'SELECT id, name, city, points FROM teams
             ORDER BY points DESC, name ASC'
        );
    }
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log($e->getMessage());
    json_fail(500, 'Помилка бази даних');
}
