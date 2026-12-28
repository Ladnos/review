-- Учебная база для всех задач по SQL (PostgreSQL). Скрипт можно запускать повторно.
DROP TABLE IF EXISTS events, orders, users, employees, departments;

CREATE TABLE departments (
    id   int PRIMARY KEY,
    name text NOT NULL
);

CREATE TABLE employees (
    id            int PRIMARY KEY,
    name          text NOT NULL,
    department_id int REFERENCES departments (id),
    manager_id    int REFERENCES employees (id),
    salary        int NOT NULL
);

CREATE TABLE users (
    id         int PRIMARY KEY,
    name       text NOT NULL,
    email      text NOT NULL,
    city       text,
    created_at timestamp NOT NULL
);

CREATE TABLE orders (
    id         int PRIMARY KEY,
    user_id    int REFERENCES users (id), -- NULL: гостевой заказ
    status     text NOT NULL CHECK (status IN ('new', 'paid', 'cancelled')),
    amount     numeric(10, 2) NOT NULL,
    created_at timestamp NOT NULL
);

CREATE TABLE events (
    id         int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id    int NOT NULL REFERENCES users (id),
    type       text NOT NULL,
    created_at timestamp NOT NULL
);

INSERT INTO departments VALUES (1, 'Разработка'), (2, 'Продажи'), (3, 'Поддержка'), (4, 'Склад');

INSERT INTO employees VALUES
    (1, 'Анна',   1,    NULL, 300000),
    (2, 'Борис',  1,    1,    250000),
    (3, 'Вера',   1,    2,    250000),
    (4, 'Глеб',   1,    2,    180000),
    (5, 'Дина',   1,    2,    150000),
    (6, 'Егор',   2,    1,    200000),
    (7, 'Жанна',  2,    6,    220000),
    (8, 'Захар',  2,    6,    90000),
    (9, 'Инна',   3,    1,    100000),
    (10, 'Кирилл', NULL, 9,   80000);

INSERT INTO users VALUES
    (1, 'Алина',  'alina@example.com',  'Москва', '2026-01-05 09:00'),
    (2, 'Богдан', 'bogdan@example.com', 'Казань', '2026-01-05 12:00'),
    (3, 'Вика',   'vika@example.com',   'Москва', '2026-01-06 10:00'),
    (4, 'Гоша',   'gosha@example.com',  NULL,     '2026-01-06 18:00'),
    (5, 'Даша',   'dasha@example.com',  'Казань', '2026-02-01 08:00'),
    (6, 'Алина',  'ALINA@example.com',  'Москва', '2026-03-01 11:00');

INSERT INTO orders VALUES
    (1,  1,    'paid',      1000, '2026-01-10 10:10'),
    (2,  1,    'paid',      2000, '2026-01-20 15:00'),
    (3,  1,    'cancelled', 500,  '2026-02-03 12:00'),
    (4,  2,    'paid',      700,  '2026-01-11 09:01'),
    (5,  2,    'cancelled', 300,  '2026-01-12 14:00'),
    (6,  3,    'paid',      5000, '2026-03-01 19:30'),
    (7,  1,    'paid',      1500, '2026-04-15 11:00'),
    (8,  3,    'new',       100,  '2026-04-16 16:00'),
    (9,  5,    'cancelled', 900,  '2026-02-10 13:00'),
    (10, NULL, 'paid',      400,  '2026-04-20 20:00');

INSERT INTO events (user_id, type, created_at) VALUES
    (1, 'login', '2026-01-05 09:00'), (1, 'login', '2026-01-06 09:00'), (1, 'login', '2026-01-07 09:00'),
    (1, 'login', '2026-01-07 21:00'), (1, 'login', '2026-01-10 10:00'), (1, 'login', '2026-01-11 10:00'),
    (2, 'login', '2026-01-05 12:00'), (2, 'login', '2026-01-12 13:00'),
    (3, 'login', '2026-01-06 10:00'), (3, 'login', '2026-01-07 10:00'), (3, 'login', '2026-01-08 10:00'), (3, 'login', '2026-01-09 10:00'),
    (4, 'login', '2026-01-06 18:00'),
    (5, 'login', '2026-02-01 08:00'), (5, 'login', '2026-02-08 08:00'), (5, 'login', '2026-02-09 08:00'),
    (1, 'view', '2026-01-10 10:00'), (1, 'cart', '2026-01-10 10:05'), (1, 'purchase', '2026-01-10 10:10'),
    (2, 'view', '2026-01-11 09:00'), (2, 'purchase', '2026-01-11 09:01'), (2, 'cart', '2026-01-11 09:05'),
    (3, 'cart', '2026-01-08 10:30'),
    (4, 'view', '2026-01-06 18:05'),
    (5, 'view', '2026-02-08 08:10'), (5, 'cart', '2026-02-08 08:20');
