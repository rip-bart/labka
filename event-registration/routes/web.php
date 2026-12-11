<?php
declare(strict_types=1);

require BASE_PATH . '/app/Controllers/AuthController.php';
require BASE_PATH . '/app/Controllers/EventController.php';

// "МЕТОД путь" => функция-обработчик
$routes = [
    'GET /'                    => 'eventIndex',
    'GET /events/show'         => 'eventShow',
    'GET /events/create'       => 'eventCreateForm',     // admin
    'POST /events/create'      => 'eventStore',          // admin
    'GET /events/edit'         => 'eventEditForm',       // admin
    'POST /events/edit'        => 'eventUpdateAction',   // admin
    'POST /events/delete'      => 'eventDestroy',        // admin, только POST + CSRF
    'GET /events/participants' => 'eventParticipants',   // admin
    'POST /events/register'    => 'eventRegister',       // user
    'GET /my-tickets'          => 'myTickets',
    'POST /tickets/cancel'     => 'ticketCancelAction',
    'GET /register'            => 'showRegister',
    'POST /register'           => 'handleRegister',
    'GET /login'               => 'showLogin',
    'POST /login'              => 'handleLogin',
    'POST /logout'             => 'handleLogout',
    'GET /profile'             => 'showProfile',
    'POST /profile/token'      => 'createApiToken',
];

$handler = $routes[$_SERVER['REQUEST_METHOD'] . ' ' . $path] ?? null;
$handler ? $handler() : notFound();
