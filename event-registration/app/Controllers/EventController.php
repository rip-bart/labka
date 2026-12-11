<?php
declare(strict_types=1);

const PER_PAGE = 6;

function eventIndex(): void
{
    $q      = trim((string)($_GET['q'] ?? ''));
    $status = isAdmin() ? (string)($_GET['status'] ?? '') : 'published'; // user видит только опубликованные
    $sort   = (string)($_GET['sort'] ?? 'date_asc');
    $page   = max(1, (int)($_GET['page'] ?? 1));
    [$events, $total] = eventList($q, $status, $sort, $page, PER_PAGE);

    render('events/index', [
        'title' => 'Мероприятия', 'events' => $events, 'total' => $total,
        'page' => $page, 'pages' => max(1, (int)ceil($total / PER_PAGE)),
        'q' => $q, 'status' => $status, 'sort' => $sort,
    ]);
}

function eventShow(): void
{
    $event = eventFind((int)($_GET['id'] ?? 0));
    if (!$event || ($event['status'] === 'draft' && !isAdmin())) {
        notFound();
    }
    $user = currentUser();
    $ticket = $user ? userTicketForEvent($user['id'], (int)$event['id']) : null;
    render('events/show', ['title' => $event['title'], 'event' => $event, 'ticket' => $ticket]);
}

function eventCreateForm(): void
{
    requireAdmin();
    render('events/form', ['title' => 'Новое мероприятие', 'event' => ['status' => 'published'], 'errors' => [], 'action' => '/events/create']);
}

function eventStore(): void
{
    $user = requireAdmin();
    verifyCsrf();
    [$d, $errors] = eventValidate($_POST);
    if ($errors) {
        http_response_code(422);
        render('events/form', ['title' => 'Новое мероприятие', 'event' => $d, 'errors' => $errors, 'action' => '/events/create']);
        return;
    }
    $id = eventCreate($d, $user['id']);
    flash('success', 'Мероприятие создано.');
    redirect('/events/show?id=' . $id);
}

function eventEditForm(): void
{
    requireAdmin();
    $event = eventFind((int)($_GET['id'] ?? 0)) ?? notFound();
    render('events/form', ['title' => 'Редактирование', 'event' => $event, 'errors' => [], 'action' => '/events/edit?id=' . $event['id']]);
}

function eventUpdateAction(): void
{
    requireAdmin();
    verifyCsrf();
    $event = eventFind((int)($_GET['id'] ?? 0)) ?? notFound();
    [$d, $errors] = eventValidate($_POST);
    if ($errors) {
        http_response_code(422);
        render('events/form', ['title' => 'Редактирование', 'event' => $d + ['id' => $event['id']], 'errors' => $errors, 'action' => '/events/edit?id=' . $event['id']]);
        return;
    }
    eventUpdate((int)$event['id'], $d);
    flash('success', 'Изменения сохранены.');
    redirect('/events/show?id=' . $event['id']);
}

// Удаление: только POST + CSRF + admin
function eventDestroy(): void
{
    requireAdmin();
    verifyCsrf();
    eventDelete((int)($_POST['id'] ?? 0))
        ? flash('success', 'Мероприятие удалено.')
        : flash('error', 'Мероприятие не найдено.');
    redirect('/');
}

function eventRegister(): void
{
    $user = requireLogin();
    verifyCsrf();
    $eventId = (int)($_POST['event_id'] ?? 0);
    $phone = trim((string)($_POST['phone'] ?? ''));
    if (!validatePhone($phone)) {
        flash('error', 'Некорректный номер телефона.');
        redirect('/events/show?id=' . $eventId);
    }
    try {
        $ticket = registerForEvent($eventId, $user, $phone);
        flash('success', 'Вы зарегистрированы! Код билета: ' . $ticket['code']);
    } catch (RegistrationException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('/events/show?id=' . $eventId);
}

function eventParticipants(): void
{
    requireAdmin();
    $event = eventFind((int)($_GET['id'] ?? 0)) ?? notFound();
    render('events/participants', ['title' => 'Участники', 'event' => $event, 'participants' => participantsByEvent((int)$event['id'])]);
}

function myTickets(): void
{
    $user = requireLogin();
    render('tickets/index', ['title' => 'Мои билеты', 'tickets' => ticketsByUser($user['id'])]);
}

function ticketCancelAction(): void
{
    $user = requireLogin();
    verifyCsrf();
    ticketCancel((int)($_POST['id'] ?? 0), $user['id'])
        ? flash('success', 'Билет отменён.')
        : flash('error', 'Не удалось отменить билет.');
    redirect('/my-tickets');
}
