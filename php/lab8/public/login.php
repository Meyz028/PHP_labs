<?php
require __DIR__ . '/../src/bootstrap.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $u = trim((string)($_POST['username'] ?? ''));
    $p = (string)($_POST['password'] ?? '');

    $st = db()->prepare('SELECT password_hash FROM users WHERE username = :u');
    $st->execute([':u' => $u]);
    $hash = $st->fetchColumn();

    if ($hash !== false && password_verify($p, $hash)) {
        session_regenerate_id(true);   // захист від session fixation
        $_SESSION['is_admin'] = true;
        flash('Ви увійшли як адміністратор.');
        redirect('index.php');
    }
    http_response_code(401);
    $error = 'Невірний логін або пароль.';
}

page_header('Вхід');
if ($error) {
    echo '<div class="flash err">' . e($error) . '</div>';
}
?>
<form method="post">
  <?= csrf_field() ?>
  <div class="row"><label>Логін: <input name="username" required></label></div>
  <div class="row"><label>Пароль: <input type="password" name="password" required></label></div>
  <button>Увійти</button>
</form>
<?php page_footer();
