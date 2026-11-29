<?php $u = current_user(); $msg = flash(); ?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($pageTitle ?? '') ? $pageTitle . ' · ' : '') ?><?= e($config['app_name']) ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php if ($u): ?>
<nav class="topnav">
  <a class="brand" href="index.php"><?= e($config['app_name']) ?></a>
  <a href="index.php">Panel</a>
  <a href="tasks.php">Görevler</a>
  <a href="projects.php">Projeler</a>
  <a href="customers.php">Müşteriler</a>
  <a href="scores.php">Puanlar</a>
  <?php if (is_admin()): ?><a href="users.php">Kullanıcılar</a><?php endif; ?>
  <span class="spacer"></span>
  <a href="profile.php" title="Şifremi değiştir"><?= e($u['name']) ?><?= $u['role'] === 'admin' ? ' (admin)' : '' ?></a>
  <a href="logout.php">Çıkış</a>
</nav>
<?php endif; ?>
<main>
<?php if ($msg): ?><div class="flash"><?= e($msg) ?></div><?php endif; ?>
