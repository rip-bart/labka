<h1>Мои билеты</h1>
<?php if (!$tickets): ?>
  <p class="muted">У вас пока нет билетов. <a href="/">Выберите мероприятие</a></p>
<?php else: ?>
  <div class="table-wrap"><table>
    <tr><th>Мероприятие</th><th>Дата</th><th>Место</th><th>Код</th><th>Статус</th><th></th></tr>
    <?php foreach ($tickets as $t): ?>
      <tr>
        <td><a href="/events/show?id=<?= (int)$t['event_id'] ?>"><?= e($t['title']) ?></a></td>
        <td><?= e(formatDate($t['starts_at'])) ?></td><td><?= e($t['location']) ?></td>
        <td><code><?= e($t['code']) ?></code></td><td><?= e(statusLabel($t['status'])) ?></td>
        <td>
          <?php if ($t['status'] === 'active' && strtotime($t['starts_at']) > time()): ?>
            <form method="post" action="/tickets/cancel" onsubmit="return confirm('Отменить билет?')">
              <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
              <button class="btn small danger">Отменить</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table></div>
<?php endif; ?>
