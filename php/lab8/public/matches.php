<?php
require __DIR__ . '/../src/bootstrap.php';

$pdo   = db();
$teams = $pdo->query('SELECT id, name FROM teams ORDER BY name')->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    require_admin();

    $home  = int_in($_POST['home_team_id'] ?? null, 1, PHP_INT_MAX);
    $away  = int_in($_POST['away_team_id'] ?? null, 1, PHP_INT_MAX);
    $hs    = int_in($_POST['home_score'] ?? null, 0, 99);
    $as    = int_in($_POST['away_score'] ?? null, 0, 99);
    $date  = trim((string)($_POST['played_at'] ?? ''));
    $d     = DateTime::createFromFormat('Y-m-d', $date);

    if ($home === null || $away === null || $home === $away) {
        $errors[] = 'Оберіть дві різні команди.';
    }
    if ($hs === null || $as === null) {
        $errors[] = 'Рахунок має бути цілим числом від 0 до 99.';
    }
    if (!$d || $d->format('Y-m-d') !== $date) {
        $errors[] = 'Дата має бути у форматі РРРР-ММ-ДД.';
    }

    if (!$errors) {
        $chk = $pdo->prepare('SELECT COUNT(*) FROM teams WHERE id IN (:a, :b)');
        $chk->execute([':a' => $home, ':b' => $away]);
        if ((int)$chk->fetchColumn() !== 2) {
            $errors[] = 'Команду не знайдено.';
        }
    }

    if (!$errors) {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO matches (home_team_id, away_team_id, home_score, away_score, played_at)
                       VALUES (:h, :a, :hs, :as, :d)')
            ->execute([':h' => $home, ':a' => $away, ':hs' => $hs, ':as' => $as, ':d' => $date]);

        // Перемога = 3 очки, нічия = по 1
        $addH = $hs > $as ? 3 : ($hs === $as ? 1 : 0);
        $addA = $as > $hs ? 3 : ($hs === $as ? 1 : 0);
        $up = $pdo->prepare('UPDATE teams SET points = points + :p WHERE id = :id');
        $up->execute([':p' => $addH, ':id' => $home]);
        $up->execute([':p' => $addA, ':id' => $away]);
        $pdo->commit();

        flash('Матч додано, очки нараховано.');
        redirect('matches.php');
    }
    http_response_code(400);
}

$matches = $pdo->query('SELECT m.played_at, m.home_score, m.away_score, h.name AS home, a.name AS away
    FROM matches m JOIN teams h ON h.id = m.home_team_id JOIN teams a ON a.id = m.away_team_id
    ORDER BY m.played_at DESC, m.id DESC')->fetchAll();

page_header('Матчі');
foreach ($errors as $err) {
    echo '<div class="flash err">' . e($err) . '</div>';
}
?>
<table>
  <tr><th>Дата</th><th>Господарі</th><th>Рахунок</th><th>Гості</th></tr>
  <?php foreach ($matches as $m): ?>
    <tr>
      <td><?= e($m['played_at']) ?></td>
      <td><?= e($m['home']) ?></td>
      <td><?= (int)$m['home_score'] ?> : <?= (int)$m['away_score'] ?></td>
      <td><?= e($m['away']) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$matches): ?><tr><td colspan="4">Матчів ще немає.</td></tr><?php endif; ?>
</table>

<?php if (is_admin()): ?>
<h2>Додати матч</h2>
<form method="post">
  <?= csrf_field() ?>
  <div class="row">
    <select name="home_team_id" required>
      <?php foreach ($teams as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?>
    </select>
    <input type="number" name="home_score" min="0" max="99" style="width:60px" required> :
    <input type="number" name="away_score" min="0" max="99" style="width:60px" required>
    <select name="away_team_id" required>
      <?php foreach ($teams as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?>
    </select>
    <input type="date" name="played_at" value="<?= e(date('Y-m-d')) ?>" required>
    <button>Додати</button>
  </div>
</form>
<?php else: ?>
  <p class="muted">Додавати матчі може лише адміністратор.</p>
<?php endif;
page_footer();
