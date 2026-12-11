# EventReg — система регистрации на мероприятия (вариант 7)

PHP 8 + MySQL (PDO). Роли **admin** и **user**, CRUD мероприятий, поиск/фильтр/сортировка/пагинация,
регистрация на мероприятия с билетами, REST API с Bearer-токенами, защита от SQL Injection, XSS и CSRF.

## Запуск на Windows (XAMPP + VS Code)

1. Установите **XAMPP** (https://www.apachefriends.org), в XAMPP Control Panel нажмите **Start** у **MySQL**.
2. Откройте http://localhost/phpmyadmin → вкладка **Импорт** → выберите `schema.sql` → **Вперёд**.
   Создастся база `event_registration` с тестовыми данными.
3. Откройте папку проекта в VS Code. Скопируйте `.env.example` в `.env` (для XAMPP по умолчанию `DB_USER=root`, `DB_PASS=` пустой).
4. В терминале VS Code (Terminal → New Terminal):
   ```
   C:\xampp\php\php.exe -S localhost:8000 -t public public/index.php
   ```
5. Откройте http://localhost:8000

Тестовые аккаунты:

| Роль  | Email             | Пароль     |
|-------|-------------------|------------|
| admin | admin@example.com | Admin12345 |
| user  | user@example.com  | User12345  |

## Структура проекта

```
event-registration/
├── app/
│   ├── Controllers/   AuthController.php, EventController.php
│   ├── Models/        User.php, Event.php, Registration.php
│   ├── Views/         layout.php, auth/, events/, tickets/, errors/, profile.php
│   ├── api.php        REST API
│   ├── bootstrap.php  загрузка .env, настройки ошибок
│   └── helpers.php    сессия, e(), CSRF, роли
├── config/database.php   подключение PDO
├── public/            index.php (единая точка входа), .htaccess, assets/style.css
├── routes/web.php     маршруты сайта
├── storage/logs/      журнал ошибок (вне public/)
├── tests/             ValidationTest.php (PHPUnit)
├── .env.example  composer.json  schema.sql  README.md
```

## Роли и функции (use case)

- **Гость:** просмотр и поиск опубликованных мероприятий, регистрация аккаунта, вход.
- **User:** всё, что гость + регистрация на мероприятие (получает билет с кодом), «Мои билеты», отмена билета, API-токен.
- **Admin:** всё, что user + создание, изменение, удаление мероприятий, черновики, просмотр списка участников.

## ER-модель

```mermaid
erDiagram
    users ||--o{ events : "создаёт (created_by)"
    users ||--o| participants : "user_id"
    users ||--o{ api_tokens : "user_id"
    events ||--o{ tickets : "event_id"
    participants ||--o{ tickets : "participant_id"
    users { int id PK; varchar name; varchar email UK; varchar password_hash; enum role }
    events { int id PK; varchar title; text description; varchar location; datetime starts_at; int capacity; decimal price; enum status; int created_by FK }
    participants { int id PK; int user_id FK; varchar full_name; varchar email; varchar phone }
    tickets { int id PK; int event_id FK; int participant_id FK; char code UK; enum status }
    api_tokens { int id PK; int user_id FK; char token_hash UK; datetime expires_at }
```

Индексы: уникальные `users.email`, `tickets.code`, `(tickets.event_id, participant_id)` — нельзя дважды зарегистрироваться;
обычные `events.starts_at`, `events.status`, `events.title`. Все таблицы: InnoDB, utf8mb4, `created_at`/`updated_at`.

## Маршруты сайта

| Метод | Путь | Доступ | Действие |
|---|---|---|---|
| GET | `/` | все | список, поиск `q`, `sort`, `status` (admin), `page` |
| GET | `/events/show?id=` | все | карточка мероприятия |
| GET/POST | `/events/create` | admin | создание |
| GET/POST | `/events/edit?id=` | admin | изменение |
| POST | `/events/delete` | admin + CSRF | удаление |
| GET | `/events/participants?id=` | admin | участники |
| POST | `/events/register` | user + CSRF | регистрация на мероприятие |
| GET | `/my-tickets`, POST `/tickets/cancel` | user | мои билеты, отмена |
| GET/POST | `/register`, `/login`; POST `/logout` | — | аккаунт |
| GET `/profile`, POST `/profile/token` | user | профиль, API-токен |

## REST API

Токен: войти → **Профиль** → «Создать новый токен». В БД хранится только SHA-256 хэш, срок 30 дней.

| Метод | Endpoint | Доступ | Коды |
|---|---|---|---|
| GET | `/api/events?q=&page=` | все | 200 |
| GET | `/api/events/{id}` | все | 200, 404 |
| POST | `/api/events` | admin | 201, 400, 401, 403, 422 |
| PUT | `/api/events/{id}` | admin | 200, 400, 404, 422 |
| DELETE | `/api/events/{id}` | admin | 204, 404 |
| POST | `/api/events/{id}/register` | user | 201, 401, 404, 409, 422 |
| GET | `/api/events/{id}/participants` | admin | 200, 403, 404 |
| GET | `/api/my/tickets` | user | 200, 401 |

Примеры (cURL, в Windows удобнее Postman):
```
curl -i http://localhost:8000/api/events
curl -i -X POST http://localhost:8000/api/events -H "Authorization: Bearer TOKEN" -H "Content-Type: application/json" -d "{\"title\":\"Хакатон\",\"description\":\"24 часа\",\"location\":\"Алматы\",\"starts_at\":\"2027-03-01 10:00\",\"capacity\":50}"
curl -i -X POST http://localhost:8000/api/events/1/register -H "Authorization: Bearer TOKEN" -d "{\"phone\":\"+7 701 111 22 33\"}"
curl -i -X DELETE http://localhost:8000/api/events/1 -H "Authorization: Bearer TOKEN"
```

## Безопасность

- **SQL Injection:** все запросы через PDO `prepare/execute`, `ATTR_EMULATE_PREPARES=false`; сортировка только из белого списка.
- **XSS:** любой вывод через `e()` = `htmlspecialchars(ENT_QUOTES)`.
- **CSRF:** случайный токен в сессии, скрытое поле во всех POST-формах, проверка `hash_equals`, иначе 419. Удаление только POST.
- **Пароли:** `password_hash(PASSWORD_DEFAULT)` / `password_verify`.
- **Сессия:** `session_regenerate_id(true)` после входа, cookie `HttpOnly`, `SameSite=Lax`, `Secure` в production, `use_strict_mode`.
- **Роли:** проверяются на сервере (`requireAdmin()`, `requireApiAdmin()`), а не только скрытием кнопок.
- **Гонки:** регистрация в транзакции с `SELECT … FOR UPDATE` — мест не станет больше, чем `capacity`.
- **Ошибки:** в production `display_errors=0`, журнал в `storage/logs/app.log`.

## Тест-кейсы

| ID | Тест | Ожидаемый результат | Тип |
|---|---|---|---|
| T01 | Регистрация с корректными данными | Аккаунт создан, переход на /login | Позитив |
| T02 | Повторный email | «уже существует», 422, новой записи нет | Негатив |
| T03 | Неверный пароль | 401, сессия не создана | Негатив |
| T04 | User открывает /events/create | 403 Forbidden | Безопасность |
| T05 | POST /events/delete без CSRF | 419, запись не удалена | Безопасность |
| T06 | Название `<script>alert(1)</script>` | Выводится как текст | XSS |
| T07 | Поиск `' OR 1=1 --` | 200, SQL не ломается, ничего лишнего | SQLi |
| T08 | GET /api/events | 200, корректный JSON | API |
| T09 | GET /api/events/999 | 404 JSON | API |
| T10 | Admin POST /api/events | 201 и новый id | API |
| T11 | POST /api/events с токеном user | 403 | API |
| T12 | Повторная регистрация на мероприятие | 409 «уже зарегистрированы» | API |
| T13 | Регистрация, когда мест нет | 409 «Свободных мест нет» | Негатив |
| T14 | POST /api/events с пустыми полями | 422 + список ошибок полей | API |

Юнит-тесты: `composer install`, затем `vendor/bin/phpunit tests`.

## Подготовка к production (deploy checklist)

- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] Web root указывает только на папку `public/`
- [ ] `.env` создан на сервере, в Git только `.env.example`
- [ ] `APP_ENV=production` (display_errors=Off, cookie Secure), `log_errors=On`
- [ ] Отдельный пользователь БД с правами только SELECT/INSERT/UPDATE/DELETE на `event_registration`
- [ ] HTTPS-сертификат (например, Let’s Encrypt)
- [ ] Права на запись только у `storage/logs`
- [ ] Резервная копия: `mysqldump event_registration > backup.sql`
- [ ] Сменить пароли тестовых аккаунтов
