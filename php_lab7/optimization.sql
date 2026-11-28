-- Практична робота №7, варіант 3. Індекс на стовпець author (використовується у findByAuthor()
-- та у внутрішньому запиті N+1: SELECT COUNT(*) FROM articles WHERE author = ...).
--
-- Виконувати в phpMyAdmin (вкладка SQL) або: mysql -u root -p practicum4 < optimization.sql
-- ВАЖЛИВО: спочатку згенеруйте дані (php seed.php) — на таблиці з 6 рядками різниці не буде видно.

USE practicum4;

-- 0. Скинути індекс, якщо він лишився з попередніх спроб (якщо його немає — буде помилка, це нормально).
-- DROP INDEX idx_articles_author ON articles;

-- 1. EXPLAIN ДО індексу: очікується type = ALL (повне сканування), rows ≈ кількість рядків таблиці.
EXPLAIN SELECT * FROM articles WHERE author = 'Олена Коваленко';

-- 2. Створення індексу.
CREATE INDEX idx_articles_author ON articles (author);

-- 3. EXPLAIN ПІСЛЯ індексу: очікується type = ref, rows ≈ кількість статей цього автора.
EXPLAIN SELECT * FROM articles WHERE author = 'Олена Коваленко';

-- 4. Те саме для внутрішнього запиту з N+1-циклу.
EXPLAIN SELECT COUNT(*) FROM articles WHERE author = 'Олена Коваленко';

-- 5. Додатково (необов'язково): індекс для сортування ORDER BY published_at у listRecent().
-- CREATE INDEX idx_articles_published_at ON articles (published_at);
-- EXPLAIN SELECT * FROM articles ORDER BY published_at DESC, id DESC LIMIT 5;

-- Щоб повторити експеримент «без індексу»:
-- DROP INDEX idx_articles_author ON articles;
