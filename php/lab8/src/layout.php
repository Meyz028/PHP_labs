<?php
declare(strict_types=1);

function page_header(string $title): void
{
    $flash = take_flash();
    ?>
<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — Спортивна ліга</title>
<style>
 body{font-family:system-ui,Arial,sans-serif;max-width:900px;margin:0 auto;padding:16px;color:#222}
 nav{display:flex;gap:16px;align-items:center;border-bottom:1px solid #ddd;padding-bottom:10px;margin-bottom:16px}
 nav .sp{flex:1}
 table{border-collapse:collapse;width:100%;margin:12px 0}
 th,td{border:1px solid #ddd;padding:6px 10px;text-align:left}
 th{background:#f4f4f4}
 input,select,button{padding:6px 8px;font-size:14px}
 form.inline{display:inline}
 .flash{padding:8px 12px;border-radius:4px;margin-bottom:12px}
 .ok{background:#e6f6e6}.err{background:#fde8e8}
 .muted{color:#777;font-size:13px}
 .row{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:8px 0}
</style>
</head>
<body>
<nav>
  <strong>Спортивна ліга</strong>
  <a href="index.php">Турнірна таблиця</a>
  <a href="matches.php">Матчі</a>
  <a href="api.php">API</a>
  <span class="sp"></span>
  <?php if (is_admin()): ?>
    <span class="muted">Адміністратор</span>
    <form class="inline" method="post" action="logout.php"><?= csrf_field() ?><button>Вийти</button></form>
  <?php else: ?>
    <a href="login.php">Вхід</a>
  <?php endif; ?>
</nav>
<?php if ($flash): ?>
  <div class="flash <?= $flash['type'] === 'err' ? 'err' : 'ok' ?>"><?= e($flash['msg']) ?></div>
<?php endif; ?>
<h1><?= e($title) ?></h1>
<?php
}

function page_footer(): void
{
    echo "</body>\n</html>";
}
