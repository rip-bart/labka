<div class="head">
  <h1>Мероприятия <span class="muted">(<?= (int)$total ?>)</span></h1>
</div>

<form method="get" action="/" class="filters">
  <input name="q" value="<?= e($q) ?>" placeholder="Поиск по названию или месту">
  <?php if (isAdmin()): ?>
    <select name="status">
      <option value="">Все статусы</option>
      <?php foreach (EVENT_STATUSES as $s): ?>
        <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(statusLabel($s)) ?></option>
      <?php endforeach; ?>
    </select>
  <?php endif; ?>
  <select name="sort">
    <?php foreach (['date_asc' => 'Сначала ближайшие', 'date_desc' => 'Сначала поздние', 'title' => 'По названию', 'new' => 'Новые'] as $k => $label): ?>
      <option value="<?= e($k) ?>" <?= $sort === $k ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn">Найти</button>
</form>

<?php if (!$events): ?>
  <p class="muted">Ничего не найдено.</p>
<?php endif; ?>

<div class="grid">
  <?php foreach ($events as $ev): ?>
    <a class="card event" href="/events/show?id=<?= (int)$ev['id'] ?>">
      <span class="status s-<?= e($ev['status']) ?>"><?= e(statusLabel($ev['status'])) ?></span>
      <h3><?= e($ev['title']) ?></h3>
      <p class="muted">📅 <?= e(formatDate($ev['starts_at'])) ?><br>📍 <?= e($ev['location']) ?></p>
      <p>Мест: <?= (int)$ev['registered'] ?> / <?= (int)$ev['capacity'] ?> ·
         <?= (float)$ev['price'] > 0 ? e(number_format((float)$ev['price'], 0, '.', ' ')) . ' ₸' : 'Бесплатно' ?></p>
    </a>
  <?php endforeach; ?>
</div>

<?php if ($pages > 1): ?>
  <nav class="pagination">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
      <?php $qs = http_build_query(['q' => $q, 'status' => $status, 'sort' => $sort, 'page' => $i]); ?>
      <a href="/?<?= e($qs) ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </nav>
<?php endif; ?>
