<?php $authUser = currentUser(); ?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'EventReg') ?> · EventReg</title>
  <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header class="top">
  <div class="wrap bar">
    <a class="logo" href="/">🎫 EventReg</a>
    <nav>
      <a href="/">Мероприятия</a>
      <?php if ($authUser): ?>
        <a href="/my-tickets">Мои билеты</a>
        <?php if ($authUser['role'] === 'admin'): ?><a href="/events/create">+ Мероприятие</a><?php endif; ?>
        <a href="/profile"><?= e($authUser['name']) ?> <span class="badge"><?= e($authUser['role']) ?></span></a>
        <form method="post" action="/logout" class="inline"><?= csrfField() ?><button class="link">Выйти</button></form>
      <?php else: ?>
        <a href="/login">Вход</a>
        <a href="/register">Регистрация</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="wrap">
  <?php if ($msg = flash('success')): ?><div class="alert ok"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($msg = flash('error')): ?><div class="alert err"><?= e($msg) ?></div><?php endif; ?>
  <?php require $viewFile; ?>
</main>
</body>
</html>
