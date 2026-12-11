-- Вариант 7: Система регистрации на мероприятия
-- Кодировка UTF8MB4, внешние ключи, индексы, created_at/updated_at, тестовые данные

CREATE DATABASE IF NOT EXISTS event_registration
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE event_registration;
SET NAMES utf8mb4;

DROP TABLE IF EXISTS api_tokens, tickets, participants, events, users;

-- 1. Пользователи системы (admin / user)
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','user') NOT NULL DEFAULT 'user',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Мероприятия (основной ресурс для CRUD)
CREATE TABLE events (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  location    VARCHAR(150) NOT NULL,
  starts_at   DATETIME NOT NULL,
  capacity    INT UNSIGNED NOT NULL,
  price       DECIMAL(10,2) NOT NULL DEFAULT 0,
  status      ENUM('draft','published','cancelled') NOT NULL DEFAULT 'published',
  created_by  INT UNSIGNED NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_events_starts_at (starts_at),
  KEY idx_events_status (status),
  KEY idx_events_title (title),
  CONSTRAINT fk_events_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Участники (анкета человека, который регистрируется)
CREATE TABLE participants (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NULL,
  full_name  VARCHAR(100) NOT NULL,
  email      VARCHAR(190) NOT NULL,
  phone      VARCHAR(20) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_participants_user (user_id),
  KEY idx_participants_email (email),
  CONSTRAINT fk_participants_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Билеты (связь «участник ↔ мероприятие»)
CREATE TABLE tickets (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id       INT UNSIGNED NOT NULL,
  participant_id INT UNSIGNED NOT NULL,
  code           CHAR(12) NOT NULL,
  status         ENUM('active','cancelled','used') NOT NULL DEFAULT 'active',
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tickets_code (code),
  UNIQUE KEY uq_tickets_event_participant (event_id, participant_id),
  KEY idx_tickets_status (status),
  CONSTRAINT fk_tickets_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  CONSTRAINT fk_tickets_participant FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. API-токены (хранится только SHA-256 хэш)
CREATE TABLE api_tokens (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_api_tokens_hash (token_hash),
  CONSTRAINT fk_api_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Тестовые данные
-- admin@example.com / Admin12345   и   user@example.com / User12345
INSERT INTO users (name, email, password_hash, role) VALUES
('Администратор', 'admin@example.com', '$2y$10$fVKKurLzEfMYv590ihIZ4Og4mU9j9.YjhrSUxJq4/inym2CKn.uVi', 'admin'),
('Айгерим',       'user@example.com',  '$2y$10$gfWyz3LGjVEFrClCmkSiu.dUExuWY5MIae.WY16gu/vLTZoGINfRG', 'user');

INSERT INTO events (title, description, location, starts_at, capacity, price, status, created_by) VALUES
('IT-конференция «Digital Qazaqstan»', 'Доклады о веб-разработке, ИИ и кибербезопасности.', 'Астана, EXPO', DATE_ADD(NOW(), INTERVAL 30 DAY), 200, 5000, 'published', 1),
('Мастер-класс по PHP и MySQL', 'Практика: PDO, сессии, REST API.', 'Петропавловск, СКУ, ауд. 305', DATE_ADD(NOW(), INTERVAL 10 DAY), 25, 0, 'published', 1),
('Хакатон для студентов', '24 часа командной разработки.', 'Алматы, IT-хаб', DATE_ADD(NOW(), INTERVAL 45 DAY), 60, 0, 'published', 1),
('Концерт студенческих групп', 'Вечер живой музыки.', 'Петропавловск, Дворец культуры', DATE_ADD(NOW(), INTERVAL 20 DAY), 2, 1500, 'published', 1),
('Семинар по Git (черновик)', 'Ещё готовится.', 'Онлайн', DATE_ADD(NOW(), INTERVAL 60 DAY), 100, 0, 'draft', 1);

INSERT INTO participants (user_id, full_name, email, phone) VALUES
(2, 'Айгерим', 'user@example.com', '+7 701 111 22 33');

INSERT INTO tickets (event_id, participant_id, code, status) VALUES
(2, 1, 'A1B2C3D4E5F6', 'active');
