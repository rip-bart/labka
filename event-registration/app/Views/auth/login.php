<div class="card narrow">
  <h1>Вход</h1>
  <?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="/login">
    <?= csrfField() ?>
    <label>Email <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required></label>
    <label>Пароль <input type="password" name="password" required></label>
    <button class="btn">Войти</button>
  </form>
  <p class="muted">Нет аккаунта? <a href="/register">Зарегистрируйтесь</a></p>
</div>
