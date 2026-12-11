<div class="card">
  <h1>Участники: <?= e($event['title']) ?></h1>
  <p class="muted">Зарегистрировано <?= (int)$event['registered'] ?> из <?= (int)$event['capacity'] ?></p>
  <?php if (!$participants): ?>
    <p>Пока никто не зарегистрировался.</p>
  <?php else: ?>
    <div class="table-wrap"><table>
      <tr><th>#</th><th>ФИО</th><th>Email</th><th>Телефон</th><th>Билет</th><th>Статус</th><th>Дата</th></tr>
      <?php foreach ($participants as $i => $p): ?>
        <tr>
          <td><?= $i + 1 ?></td><td><?= e($p['full_name']) ?></td><td><?= e($p['email']) ?></td>
          <td><?= e($p['phone'] ?? '—') ?></td><td><code><?= e($p['code']) ?></code></td>
          <td><?= e(statusLabel($p['status'])) ?></td><td><?= e(formatDate($p['created_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </table></div>
  <?php endif; ?>
  <p><a href="/events/show?id=<?= (int)$event['id'] ?>">← К мероприятию</a></p>
</div>
