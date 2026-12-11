<?php
declare(strict_types=1);

const EVENT_STATUSES = ['draft', 'published', 'cancelled'];
const EVENT_SORTS = [
    'date_asc'  => 'e.starts_at ASC',
    'date_desc' => 'e.starts_at DESC',
    'title'     => 'e.title ASC',
    'new'       => 'e.created_at DESC',
];

// Серверная валидация мероприятия: возвращает [чистые данные, ошибки]
function eventValidate(array $in): array
{
    $d = [
        'title'       => trim((string)($in['title'] ?? '')),
        'description' => trim((string)($in['description'] ?? '')),
        'location'    => trim((string)($in['location'] ?? '')),
        'starts_at'   => trim((string)($in['starts_at'] ?? '')),
        'capacity'    => $in['capacity'] ?? '',
        'price'       => $in['price'] ?? 0,
        'status'      => (string)($in['status'] ?? 'published'),
    ];
    $errors = [];

    $len = mb_strlen($d['title']);
    if ($len < 3 || $len > 150) {
        $errors['title'] = 'Название: от 3 до 150 символов.';
    }
    if ($d['description'] === '' || mb_strlen($d['description']) > 5000) {
        $errors['description'] = 'Описание обязательно (до 5000 символов).';
    }
    if ($d['location'] === '' || mb_strlen($d['location']) > 150) {
        $errors['location'] = 'Укажите место проведения (до 150 символов).';
    }

    $dt = DateTime::createFromFormat('!Y-m-d\TH:i', $d['starts_at'])
        ?: DateTime::createFromFormat('!Y-m-d H:i:s', $d['starts_at'])
        ?: DateTime::createFromFormat('!Y-m-d H:i', $d['starts_at']);
    if (!$dt) {
        $errors['starts_at'] = 'Дата и время в формате ГГГГ-ММ-ДД ЧЧ:ММ.';
    } else {
        $d['starts_at'] = $dt->format('Y-m-d H:i:s');
    }

    $capacity = filter_var($d['capacity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
    if ($capacity === false) {
        $errors['capacity'] = 'Количество мест: целое число от 1 до 100000.';
    } else {
        $d['capacity'] = $capacity;
    }

    $price = filter_var($d['price'] === '' ? 0 : $d['price'], FILTER_VALIDATE_FLOAT);
    if ($price === false || $price < 0 || $price > 10000000) {
        $errors['price'] = 'Цена: число от 0.';
    } else {
        $d['price'] = round($price, 2);
    }

    if (!in_array($d['status'], EVENT_STATUSES, true)) {
        $errors['status'] = 'Недопустимый статус.';
    }
    return [$d, $errors];
}

const EVENT_SELECT = "SELECT e.*,
    (SELECT COUNT(*) FROM tickets t WHERE t.event_id = e.id AND t.status <> 'cancelled') AS registered
    FROM events e";

// Поиск + фильтр + сортировка + пагинация
function eventList(string $q, string $status, string $sort, int $page, int $perPage): array
{
    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = '(e.title LIKE :q1 OR e.location LIKE :q2)';
        $params['q1'] = $params['q2'] = '%' . $q . '%';
    }
    if (in_array($status, EVENT_STATUSES, true)) {
        $where[] = 'e.status = :status';
        $params['status'] = $status;
    }
    $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $orderBy = EVENT_SORTS[$sort] ?? EVENT_SORTS['date_asc']; // только из белого списка

    $count = db()->prepare("SELECT COUNT(*) FROM events e $sqlWhere");
    $count->execute($params);
    $total = (int)$count->fetchColumn();

    $offset = ($page - 1) * $perPage;
    $st = db()->prepare(EVENT_SELECT . " $sqlWhere ORDER BY $orderBy LIMIT $perPage OFFSET $offset");
    $st->execute($params);
    return [$st->fetchAll(), $total];
}

function eventFind(int $id): ?array
{
    $st = db()->prepare(EVENT_SELECT . ' WHERE e.id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function eventCreate(array $d, int $userId): int
{
    $st = db()->prepare(
        'INSERT INTO events (title, description, location, starts_at, capacity, price, status, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $st->execute([$d['title'], $d['description'], $d['location'], $d['starts_at'],
                  $d['capacity'], $d['price'], $d['status'], $userId]);
    return (int)db()->lastInsertId();
}

function eventUpdate(int $id, array $d): void
{
    $st = db()->prepare(
        'UPDATE events SET title=?, description=?, location=?, starts_at=?, capacity=?, price=?, status=? WHERE id=?'
    );
    $st->execute([$d['title'], $d['description'], $d['location'], $d['starts_at'],
                  $d['capacity'], $d['price'], $d['status'], $id]);
}

function eventDelete(int $id): bool
{
    $st = db()->prepare('DELETE FROM events WHERE id = ?');
    $st->execute([$id]);
    return $st->rowCount() > 0;
}
