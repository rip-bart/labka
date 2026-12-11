<div class="card narrow">
  <h1>Профиль</h1>
  <p><b>Имя:</b> <?= e($user['name']) ?><br><b>Email:</b> <?= e($user['email']) ?><br><b>Роль:</b> <?= e($user['role']) ?></p>
  <hr>
  <h3>API-токен</h3>
  <p class="muted">Нужен для запросов к /api с заголовком <code>Authorization: Bearer ТОКЕН</code>. Действует 30 дней.</p>
  <?php if ($newToken): ?>
    <div class="alert ok">Скопируйте токен сейчас, он больше не будет показан:<br><code class="token"><?= e($newToken) ?></code></div>
  <?php endif; ?>
  <form method="post" action="/profile/token"><?= csrfField() ?><button class="btn">Создать новый токен</button></form>
</div>
