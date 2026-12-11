<?php $free = max(0, (int)$event['capacity'] - (int)$event['registered']); ?>
<div class="card">
  <span class="status s-<?= e($event['status']) ?>"><?= e(statusLabel($event['status'])) ?></span>
  <h1><?= e($event['title']) ?></h1>
  <p class="muted">📅 <?= e(formatDate($event['starts_at'])) ?> &nbsp; 📍 <?= e($event['location']) ?></p>
  <p><?= nl2br(e($event['description'])) ?></p>
  <p><b>Цена:</b> <?= (float)$event['price'] > 0 ? e(number_format((float)$event['price'], 0, '.', ' ')) . ' ₸' : 'Бесплатно' ?>
     &nbsp; <b>Свободно мест:</b> <?= $free ?> из <?= (int)$event['capacity'] ?></p>

  <?php if (!currentUser()): ?>
    <p><a class="btn" href="/login">Войдите, чтобы зарегистрироваться</a></p>
  <?php elseif ($ticket): ?>
    <div class="alert ok">Вы зарегистрированы. Код билета: <b><?= e($ticket['code']) ?></b></div>
  <?php elseif ($event['status'] === 'published' && $free > 0 && strtotime($event['starts_at']) > time()): ?>
    <form method="post" action="/events/register" class="row">
      <?= csrfField() ?>
      <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
      <input name="phone" placeholder="Телефон (необязательно)" maxlength="20">
      <button class="btn">Зарегистрироваться</button>
    </form>
  <?php else: ?>
    <p class="muted">Регистрация недоступна.</p>
  <?php endif; ?>

  <?php if (isAdmin()): ?>
    <hr>
    <div class="row">
      <a class="btn secondary" href="/events/edit?id=<?= (int)$event['id'] ?>">Изменить</a>
      <a class="btn secondary" href="/events/participants?id=<?= (int)$event['id'] ?>">Участники (<?= (int)$event['registered'] ?>)</a>
      <form method="post" action="/events/delete" onsubmit="return confirm('Удалить мероприятие и все билеты?')">
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int)$event['id'] ?>">
        <button class="btn danger">Удалить</button>
      </form>
    </div>
  <?php endif; ?>
</div>
