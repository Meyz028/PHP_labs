<?php
require __DIR__ . '/../src/bootstrap.php';
require_post();
csrf_check();

$_SESSION = [];
session_destroy();
header('Location: index.php');
exit;
