<?php
require __DIR__ . '/../src/bootstrap.php';

$pdo  = db();
$city = trim((string)($_GET['city'] ?? ''));

// Білий список для сортування: назву колонки не можна передати через prepare()
$allowedSort = ['name', 'city', 'points'];
$sort = in_array($_GET['sort'] ?? '', $allowedSort, true) ? $_GET['sort'] : 'points';
$dir  = $sort === 'points' ? 'DESC' : 'ASC';

// Крок 1: підготовлений запит замість конкатенації
if ($city !== '') {
    $stmt = $pdo->prepare("SELECT id, name, city, points FROM teams WHERE city = :city ORDER BY $sort $dir, name");
    $stmt->execute([':city' => $city]);
} else {
    $stmt = $pdo->query("SELECT id, name, city, points FROM teams ORDER BY $sort $dir, name");
}
$teams = $stmt->fetchAll();

page_header('Турнірна таблиця');
?>
<form method="get" class="row">
  <label>Місто: <input type="text" name="city" value="<?= e($city) ?>"></label>
  <label>Сортування:
    <select name="sort">
      <?php foreach (['points' => 'Очки', 'name' => 'Назва', 'city' => 'Місто'] as $k => $label): ?>
        <option value="<?= e($k) ?>" <?= $sort === $k ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button>Фільтрувати</button>
  <a href="index.php">Скинути</a>
</form>

<table>
  <tr><th>#</th><th>Команда</th><th>Місто</th><th>Очки</th><?php if (is_admin()): ?><th>Дії (адмін)</th><?php endif; ?></tr>
  <?php foreach ($teams as $i => $t): ?>
    <tr>
      <td><?= $i + 1 ?></td>
      <td><?= e($t['name']) ?></td>
      <td><?= e($t['city']) ?></td>
      <td><?= (int)$t['points'] ?></td>
      <?php if (is_admin()): ?>
      <td>
        <form class="inline" method="post" action="points_update.php">
          <?= csrf_field() ?>
          <input type="hidden" name="team_id" value="<?= (int)$t['id'] ?>">
          <input type="number" name="points" min="1" max="1000" value="3" style="width:70px" required>
          <button>+ очок</button>
        </form>
        <a href="team_form.php?id=<?= (int)$t['id'] ?>">Редагувати</a>
        <form class="inline" method="post" action="team_delete.php"
              onsubmit="return confirm('Видалити команду?')">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
          <button>Видалити</button>
        </form>
      </td>
      <?php endif; ?>
    </tr>
  <?php endforeach; ?>
  <?php if (!$teams): ?>
    <tr><td colspan="5">Нічого не знайдено.</td></tr>
  <?php endif; ?>
</table>

<?php if (is_admin()): ?>
  <p><a href="team_form.php">+ Додати команду</a></p>
<?php else: ?>
  <p class="muted">Для змін увійдіть як адміністратор.</p>
<?php endif;
page_footer();
