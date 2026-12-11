<div class="card narrow">
  <h1>Регистрация</h1>
  <form method="post" action="/register" novalidate>
    <?= csrfField() ?>
    <label>Имя <input name="name" value="<?= e($_POST['name'] ?? '') ?>" required maxlength="100"></label>
    <?php if (isset($errors['name'])): ?><small class="error"><?= e($errors['name']) ?></small><?php endif; ?>
    <label>Email <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required></label>
    <?php if (isset($errors['email'])): ?><small class="error"><?= e($errors['email']) ?></small><?php endif; ?>
    <label>Пароль <input type="password" name="password" required minlength="8"></label>
    <?php if (isset($errors['password'])): ?><small class="error"><?= e($errors['password']) ?></small><?php endif; ?>
    <label>Повторите пароль <input type="password" name="password_confirm" required></label>
    <?php if (isset($errors['password_confirm'])): ?><small class="error"><?= e($errors['password_confirm']) ?></small><?php endif; ?>
    <button class="btn">Создать аккаунт</button>
  </form>
</div>
