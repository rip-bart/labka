<?php
$startsValue = !empty($event['starts_at']) ? str_replace(' ', 'T', substr((string)$event['starts_at'], 0, 16)) : '';
$err = fn(string $f) => isset($errors[$f]) ? '<small class="error">' . e($errors[$f]) . '</small>' : '';
?>
<div class="card narrow">
  <h1><?= e($title) ?></h1>
  <form method="post" action="<?= e($action) ?>" novalidate>
    <?= csrfField() ?>
    <label>Название <input name="title" value="<?= e($event['title'] ?? '') ?>" maxlength="150" required></label><?= $err('title') ?>
    <label>Описание <textarea name="description" rows="5" required><?= e($event['description'] ?? '') ?></textarea></label><?= $err('description') ?>
    <label>Место проведения <input name="location" value="<?= e($event['location'] ?? '') ?>" maxlength="150" required></label><?= $err('location') ?>
    <label>Дата и время <input type="datetime-local" name="starts_at" value="<?= e($startsValue) ?>" required></label><?= $err('starts_at') ?>
    <div class="row">
      <label>Мест <input type="number" name="capacity" min="1" value="<?= e($event['capacity'] ?? '') ?>" required></label>
      <label>Цена, ₸ <input type="number" name="price" min="0" step="0.01" value="<?= e($event['price'] ?? '0') ?>"></label>
    </div>
    <?= $err('capacity') ?><?= $err('price') ?>
    <label>Статус
      <select name="status">
        <?php foreach (EVENT_STATUSES as $s): ?>
          <option value="<?= e($s) ?>" <?= ($event['status'] ?? '') === $s ? 'selected' : '' ?>><?= e(statusLabel($s)) ?></option>
        <?php endforeach; ?>
      </select>
    </label><?= $err('status') ?>
    <button class="btn">Сохранить</button>
    <a href="/" class="muted">Отмена</a>
  </form>
</div>
