<?php
require __DIR__ . '/../src/bootstrap.php';
require_admin();

$pdo = db();
$id  = int_in($_GET['id'] ?? $_POST['id'] ?? null, 1, PHP_INT_MAX);
$team = ['name' => '', 'city' => ''];

if ($id !== null) {
    $st = $pdo->prepare('SELECT id, name, city FROM teams WHERE id = :id');
    $st->execute([':id' => $id]);
    $team = $st->fetch();
    if (!$team) {
        http_response_code(404);
        die('Команду не знайдено');
    }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    [$name, $city, $errors] = validate_team($_POST);
    $team['name'] = $name;
    $team['city'] = $city;

    if (!$errors) {
        if ($id !== null) {
            $st = $pdo->prepare('UPDATE teams SET name = :n, city = :c WHERE id = :id');
            $st->execute([':n' => $name, ':c' => $city, ':id' => $id]);
            flash('Команду оновлено.');
        } else {
            $st = $pdo->prepare('INSERT INTO teams (name, city, points) VALUES (:n, :c, 0)');
            $st->execute([':n' => $name, ':c' => $city]);
            flash('Команду додано.');
        }
        redirect('index.php');
    }
    http_response_code(400);
}

page_header($id !== null ? 'Редагувати команду' : 'Додати команду');
foreach ($errors as $err) {
    echo '<div class="flash err">' . e($err) . '</div>';
}
?>
<form method="post">
  <?= csrf_field() ?>
  <?php if ($id !== null): ?><input type="hidden" name="id" value="<?= (int)$id ?>"><?php endif; ?>
  <div class="row"><label>Назва: <input name="name" maxlength="100" value="<?= e($team['name']) ?>" required></label></div>
  <div class="row"><label>Місто: <input name="city" maxlength="100" value="<?= e($team['city']) ?>" required></label></div>
  <button>Зберегти</button> <a href="index.php">Скасувати</a>
</form>
<?php page_footer();
