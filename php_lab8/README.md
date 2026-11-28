# Практична робота №8. Безпека PHP-застосунків: пошук і усунення типових вразливостей

**Варіант 3 — Блог/CMS для статей.**

## Про проєкт

Підсумковий (фінальний) застосунок курсу: блог із переглядом, фільтром, додаванням, редагуванням, видаленням і публікацією статей, сторінкою живого пошуку на AJAX та власним JSON API. Він об'єднує результати практикумів №1–7 (PHP-структури й виведення, ООП-репозиторій, PDO/MySQL, `fetch` і JSON, API, оптимізації), а головне — містить усі виправлення за результатами аудиту безпеки: захист від SQL-ін'єкцій, XSS та CSRF, серверну валідацію, POST-only для дій, що змінюють дані, і безпечну обробку помилок. Дизайн перевикористано з попередніх практичних робіт (`style.css`).

## Основний функціонал

- **Застосунок:** `index.php` (список, фільтр за автором, додавання), `edit.php` (редагування), `delete.php` та `publish.php` (видалення й доменна дія «опублікувати»), `live.php` (живий пошук і додавання через AJAX), `api.php` (JSON API).
- **SQL-ін'єкції:** усі запити зі значеннями користувача виконуються через підготовлені запити (`prepare()`/`execute()`); `LIMIT` передається через `bindValue(..., PDO::PARAM_INT)`, а службові символи `LIKE` екрануються; у текст SQL потрапляють лише фіксовані фрагменти коду.
- **XSS:** увесь вивід даних користувача (у тому числі поле `content` у списку й у `<textarea>` форми редагування) екранується функцією `e()` (`htmlspecialchars` з `ENT_QUOTES | ENT_SUBSTITUTE`), у JavaScript — `escapeHtml()`; інлайнових обробників подій і скриптів немає, а заголовок `Content-Security-Policy: default-src 'self'` блокує виконання сторонніх і вбудованих скриптів як додатковий рубіж захисту.
- **CSRF:** токен (`bin2hex(random_bytes(32))`) зберігається в сесії; кожна POST-форма містить приховане поле `csrf_token` (`csrfField()`), AJAX-запити — заголовок `X-CSRF-Token`; перевірка через `hash_equals()`; запит без дійсного токена повертає `403` і нічого не змінює. Додатково cookie сесії має прапорці `HttpOnly` та `SameSite=Lax`.
- **Серверна валідація:** функція `validateArticleInput()` (спільна для форм і API): значення мають бути рядками (масив `title[]=...` → помилка), обов'язкові поля не можуть бути порожніми, діють обмеження довжини (`title` ≤ 255, `author` ≤ 100, `content` ≤ 10000), видаляються керуючі символи, некоректний UTF-8 й дата не у форматі `рррр-мм-дд` відхиляються. Від'ємні або нечислові `id` відхиляються (`toPositiveInt()`).
- **Дії, що змінюють дані:** видалення, публікація, додавання та редагування виконуються лише методом POST (на GET — `405`), потребують CSRF-токена, а видалення додатково запитує підтвердження (`data-confirm` + `confirm()` у `script.js`). Підтвердження — лише зручність для користувача, справжній захист — POST і токен.
- **Обробка помилок:** `display_errors = 0`, `log_errors = 1`; глобальний обробник винятків (`set_exception_handler`) пише деталі в `error_log()`, а користувач бачить загальне повідомлення (HTML-сторінку або JSON із кодом `500`). Помилки валідації повертаються як зрозумілі повідомлення, а не як технічні винятки.
- **Оптимізації з практикуму №7 збережено:** індекс `idx_articles_author`, `GROUP BY` замість запиту в циклі (`author_articles_count`), файловий кеш `recent` із TTL та інвалідацією при зміні даних.

## Структура проєкту

```
practicum08/
├── classes/
│   └── ArticleRepository.php  # усі запити до articles (підготовлені)
├── demo/
│   └── csrf_attack.html       # «шкідлива» сторінка для демонстрації CSRF-атаки
├── lib/
│   ├── bootstrap.php          # помилки, заголовки безпеки, сесія, підключення модулів
│   ├── cache.php              # файловий кеш із TTL
│   ├── csrf.php               # генерація й перевірка CSRF-токена
│   ├── functions.php          # e(), redirect(), flash(), requirePost(), toPositiveInt() та ін.
│   ├── response.php           # JSON-відповіді, readInput(), stringParam(), parseId()
│   └── validation.php         # validateArticleInput(), ліміти довжин
├── partials/
│   ├── header.php             # спільна шапка (навігація, повідомлення, meta csrf-token)
│   └── footer.php
├── add.php                    # POST: додавання статті
├── api.php                    # JSON API (CSRF для POST)
├── API.md                     # опис контракту API
├── db.php                     # підключення до БД (PDO)
├── delete.php                 # POST: видалення статті
├── edit.php                   # форма редагування й збереження змін
├── index.php                  # список, фільтр, форма додавання
├── live.php                   # живий пошук і додавання через AJAX
├── publish.php                # POST: доменна дія «опублікувати»
├── schema.sql                 # БД practicum4, таблиця articles, індекс, тестові дані
├── script.js                  # data-confirm, живий пошук, запити з CSRF-токеном
├── style.css                  # оформлення вебсторінки
└── README.md                  # звіт
```

## Підготовка бази даних

Застосунок використовує ту саму базу `practicum4` (таблиця `articles`), що й практикуми №4–7. Якщо вона вже створена, цей крок можна пропустити.

1. Запустити модуль **MySQL** (у XAMPP Control Panel — **Start** навпроти MySQL).
2. Якщо бази ще немає, відкрити phpMyAdmin (`http://localhost/phpmyadmin`), вкладка **Імпорт**, вибрати `schema.sql` і натиснути **Вперед**.
3. Якщо таблицю створено раніше без індексу, виконати у вкладці **SQL**: `CREATE INDEX idx_articles_author ON articles (author);` (якщо індекс уже є — буде повідомлення про дублікат, це нормально).
4. За потреби змінити ім'я користувача й пароль у файлі `db.php` (за замовчуванням `root` без пароля).

## Як запустити локально

### Спосіб 1. Через вбудований сервер PHP

1. Розпакувати архів і відкрити папку `practicum08` у VS Code.
2. Запустити MySQL (наприклад, через XAMPP), створити базу (див. вище) та переконатися, що розширення `pdo_mysql` увімкнено (`php -m | findstr pdo` у Windows, `php -m | grep pdo` у Linux/macOS).
3. У терміналі перейти до папки проєкту:

```
cd practicum08
```

4. Запустити локальний сервер PHP:

```
php -S localhost:8000
```

5. Відкрити у браузері:

```
http://localhost:8000/index.php
```

Помилки (які користувачу не показуються) виводяться в цьому ж терміналі — це і є «лог» під час роботи з вбудованим сервером.

### Спосіб 2. Через XAMPP (Apache)

1. Скопіювати папку проєкту в каталог `htdocs` у папці XAMPP (наприклад, `<шлях до XAMPP>\htdocs\practicum08`).
2. Запустити `xampp-control.exe` і натиснути **Start** навпроти модулів **Apache** та **MySQL**.
3. За потреби створити базу (див. розділ «Підготовка бази даних»).
4. Відкрити у браузері:

```
http://localhost/practicum08/
```

Лог помилок Apache: `<шлях до XAMPP>\apache\logs\error.log` (або кнопка **Logs** біля Apache у XAMPP Control Panel).

## Звіт «до / після»

Аудит проведено на коді всіх практикумів №3–7 вашого варіанта. У колонці «До» — що було в попередніх версіях, у колонці «Після» — що зроблено в цьому застосунку. Значення в колонці «Перевірено» ви ставите після власного запуску відповідного payload.

### Зведена таблиця

| № | Область | Знайдено в практикумах №1–7 | Статус після виправлення | Перевірено |
|---|---------|------------------------------|---------------------------|------------|
| 1 | SQL-ін'єкції | Вразливостей не знайдено: усі запити зі значеннями користувача підготовлені, `query()` викликається лише зі сталим SQL | Підтверджено, збережено | ☐ |
| 2 | XSS | Вивід екранувався, але: у практикумі №4 назва статті вставлялась у JavaScript-рядок інлайнового `onsubmit` (крихкий шаблон); у практикумі №3 `htmlspecialchars()` без `ENT_QUOTES`; CSP не було | Усунено | ☐ |
| 3 | CSRF | Форми додавання/редагування/видалення (практикум №4), `api_add.php` (№5), `api.php` з `publish` (№6–7) приймали запити без жодного токена | Усунено, запит без токена → 403 | ☐ |
| 4 | Валідація форм | Масив у полі (`title[]=x`) давав попередження PHP і запис «Array» у БД (практикуми №4–5); не було обмежень довжини — занадто довгий `title` призводив до необробленого винятку | Усунено | ☐ |
| 5 | Дії через GET | Скрипт `seed.php` (практикум №7) видаляв і додавав записи за звичайним GET-посиланням | Скрипт не входить до застосунку; усі зміни даних — POST + токен + підтвердження | ☐ |
| 6 | Обробка помилок | На сторінках практикумів №1–4 увімкнено `display_errors`; `db.php` практикуму №4 виводив `$e->getMessage()` | Усунено, деталі лише в лозі | ☐ |

> Автентифікації в курсовому застосунку немає, тому перевірки «належності запису користувачу» (IDOR) не застосовуються — це свідоме обмеження навчального проєкту.

### 1. SQL-ін'єкції — вразливість не знайдено

**Payload:** у фільтр за автором — `' OR '1'='1` (в адресі: `index.php?author=%27%20OR%20%271%27%3D%271`) та `'; DROP TABLE articles; --`.

**Очікуваний результат:** повертається порожній список «Статей не знайдено» (значення сприймається як звичайний текст імені автора), помилок і змін у БД немає.

**Код (було = залишилось):**

```php
// ArticleRepository::search() — значення завжди окремо від тексту SQL
if ($author !== null && $author !== '') {
    $where[] = 'author = :author';
    $params[':author'] = $author;
}
if ($query !== null && $query !== '') {
    $where[] = 'title LIKE :pattern';
    $params[':pattern'] = '%' . addcslashes($query, '%_\\') . '%';
}
$stmt = $this->pdo->prepare($sql);   // $sql складається лише з фіксованих фрагментів
$stmt->execute($params);
```

### 2. XSS — крихкі місця усунено

**Payload'и:** `<script>alert(1)</script>` у полі «Текст» (`content`), `<img src=x onerror=alert(1)>` у полях «Заголовок» і «Автор»; для форми редагування — `</textarea><script>alert(1)</script>` у полі «Текст».

**Очікуваний результат:** у списку й у формі редагування payload відображається як звичайний текст, вікно `alert` не з'являється; у DevTools → Elements видно екрановані символи (`&lt;script&gt;`).

**До (практикум №4, `index.php`):** дані користувача в JavaScript-контексті атрибута:

```php
<form method="post" action="delete.php"
      onsubmit="return confirm('Видалити статтю «<?= e(addslashes($article['title'])) ?>»?');">
```

**Після:** текст підтвердження лежить у data-атрибуті й обробляється зовнішнім `script.js`; інлайнових скриптів немає, а CSP забороняє виконання сторонніх:

```php
<form method="post" action="delete.php" class="inline-form"
      data-confirm="<?= e('Видалити статтю «' . $article['title'] . '»?') ?>">
```

```js
document.addEventListener('submit', (event) => {
    const message = event.target.dataset ? event.target.dataset.confirm : null;
    if (message && !window.confirm(message)) event.preventDefault();
});
```

```php
// lib/functions.php — єдина функція екранування для всього застосунку
function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
```

```php
// lib/bootstrap.php
header("Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
```

### 3. CSRF — вразливість знайдено й усунено

**Payload:** сторінка `demo/csrf_attack.html` — форми, що надсилають POST на `publish.php`, `delete.php`, `add.php` без токена; також запит `curl` без токена.

**Спосіб перевірки «до» (практикум №4, `delete.php`):** достатньо надіслати `POST` із полем `id` — стаття видалялась. **Після:** відповідь `403 — Недійсний CSRF-токен`, статтю не змінено.

**До:**

```php
// delete.php (практикум №4)
$id = (int) ($_POST['id'] ?? 0);
$deleted = (new ArticleRepository($pdo))->deleteArticle($id);
```

**Після:**

```php
// lib/csrf.php
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfTokenIsValid(mixed $submitted): bool
{
    $expected = $_SESSION['csrf_token'] ?? '';
    return is_string($submitted) && is_string($expected)
        && $expected !== '' && hash_equals($expected, $submitted);
}

// delete.php
requirePost();   // GET → 405
requireCsrf();   // немає дійсного токена → 403
```

```php
// форма: <?= csrfField() ?>  →  <input type="hidden" name="csrf_token" value="…">
```

```php
// api.php: токен у заголовку X-CSRF-Token або в полі csrf_token
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($input['csrf_token'] ?? null);
if (!csrfTokenIsValid($token)) {
    sendError(403, 'Недійсний або відсутній CSRF-токен.');
}
```

> Токен захищає від запитів, підроблених **з чужої сторінки в браузері користувача**. Він не замінює автентифікацію: будь-який клієнт може сам отримати токен через `GET api.php?resource=csrf`.

### 4. Валідація форм — вразливість знайдено й усунено

**Payload'и (надсилати напряму, в обхід HTML-форми):** `title[]=x`; `title` довжиною 300 символів; `title` із самих пробілів; `published_at=2026-13-45`; тіло JSON із числом `{"title": 123}`.

**До (практикуми №4–5):**

```php
$title = trim((string) ($_POST['title'] ?? ''));   // масив → «Array» + попередження PHP
// довжина не перевірялась: 300 символів → PDOException «Data too long» → необроблена помилка
```

**Після:** кожен payload дає зрозумілу помилку (для форми — повідомлення на сторінці, для API — `400` з назвою поля), у БД нічого не записується:

```php
// lib/validation.php
foreach ($rules as $field => $max) {
    $value = $input[$field] ?? null;
    if ($value === null) {
        $value = '';
    } elseif (!is_string($value)) {
        $errors[$field] = "Поле {$field} має бути рядком.";
        continue;
    }
    $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', trim($value));
    if ($clean === null) { $errors[$field] = "Поле {$field} містить некоректні символи."; continue; }
    $clean = trim($clean);
    if ($clean === '') {
        $errors[$field] = "Поле {$field} є обов'язковим.";
    } elseif (mb_strlen($clean) > $max) {
        $errors[$field] = "Поле {$field} не може перевищувати {$max} символів.";
    } else {
        $data[$field] = $clean;
    }
}
```

### 5. Дії, що змінюють дані, через GET — знайдено й усунено

**Payload:** відкрити в браузері або виконати `curl` за адресою `seed.php?count=50000` (практикум №7) чи `delete.php?id=1`.

**До:** `seed.php` за GET-запитом видаляв тестові статті й вставляв до 50000 нових (потенційно — повторний перехід краулером).

**Після:** `seed.php` не входить до застосунку; видалення, публікація, додавання й редагування приймають лише POST (на GET — `405 Метод не підтримується`), потребують CSRF-токена, а видалення додатково запитує підтвердження.

```php
function requirePost(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        // …
        exit;
    }
}
```

### 6. Обробка помилок — знайдено й усунено

**Payload'и:** зупинити MySQL у XAMPP і відкрити `index.php`; `curl` із `title` довжиною 300 символів (до валідації); `api.php?resource=articles&author[]=x`.

**До:** на сторінках практикумів №1–4 було `ini_set('display_errors', '1')`, а `db.php` практикуму №4 показував користувачу текст винятку:

```php
exit('… Повідомлення: ' . htmlspecialchars($e->getMessage()));
```

**Після:** користувач бачить лише «Щось пішло не так» (або JSON `500` без деталей), а повний текст помилки — у `error_log`:

```php
// lib/bootstrap.php
ini_set('display_errors', '0');
ini_set('log_errors', '1');

function handleUncaught(Throwable $e): void
{
    error_log(sprintf('[%s] %s in %s:%d', get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));
    http_response_code(500);
    // … загальне повідомлення без технічних деталей
}
set_exception_handler('handleUncaught');
```

## Перевірка вручну

Для прикладів використано адресу вбудованого сервера (`localhost:8000`); для XAMPP замініть її на `localhost/practicum08`. У Windows PowerShell використовуйте `curl.exe` (а не `curl`) і лапки навколо URL; `-g` вимикає обробку дужок `[]`. Символи `'` та пробіли в URL подано у вигляді `%27`, `%20`.

**Спершу отримайте токен і cookie сесії** (відповідь містить `csrf_token` — скопіюйте його):

```
curl.exe -c cookies.txt "http://localhost:8000/api.php?resource=csrf"
```

Нижче `<TOKEN>` — це скопійоване значення.

| Сценарій | Команда | Очікуваний код |
|----------|---------|----------------|
| Створення без токена | `curl.exe -i -X POST "http://localhost:8000/api.php?resource=articles" -d "title=T&content=C&author=A"` | 403 |
| Створення з хибним токеном | `curl.exe -i -b cookies.txt -H "X-CSRF-Token: wrong" -X POST "http://localhost:8000/api.php?resource=articles" -d "title=T&content=C&author=A"` | 403 |
| Створення з дійсним токеном | `curl.exe -i -b cookies.txt -H "X-CSRF-Token: <TOKEN>" -X POST "http://localhost:8000/api.php?resource=articles" -d "title=Тест&content=Текст&author=Ірина"` | 201 |
| Бракує поля | `curl.exe -i -b cookies.txt -H "X-CSRF-Token: <TOKEN>" -X POST "http://localhost:8000/api.php?resource=articles" -d "title=Тест&content=Текст"` | 400 |
| Масив у `title` | `curl.exe -i -b cookies.txt -H "X-CSRF-Token: <TOKEN>" -X POST "http://localhost:8000/api.php?resource=articles" -d "title[]=x&content=Текст&author=Ірина"` | 400 |
| `title` довжиною 300 символів (PowerShell) | `curl.exe -i -b cookies.txt -H "X-CSRF-Token: <TOKEN>" -X POST "http://localhost:8000/api.php?resource=articles" -d "title=$('a' * 300)&content=Текст&author=Ірина"` | 400 |
| Порожній `title` із пробілів | `curl.exe -i -b cookies.txt -H "X-CSRF-Token: <TOKEN>" -X POST "http://localhost:8000/api.php?resource=articles" -d "title=%20%20&content=Текст&author=Ірина"` | 400 |
| Некоректна дата | `curl.exe -i -b cookies.txt -H "X-CSRF-Token: <TOKEN>" -X POST "http://localhost:8000/api.php?resource=articles" -d "title=Тест&content=Текст&author=Ірина&published_at=2026-13-45"` | 400 |
| Збереження XSS-payload'а як тексту | `curl.exe -i -b cookies.txt -H "X-CSRF-Token: <TOKEN>" -X POST "http://localhost:8000/api.php?resource=articles" -d "title=XSS%20test&content=%3Cscript%3Ealert(1)%3C%2Fscript%3E&author=Hacker"` → потім відкрити `index.php` | 201; `alert` не спливає |
| Публікація без токена | `curl.exe -i -X POST "http://localhost:8000/api.php?resource=articles&action=publish&id=1"` | 403 |
| Публікація з токеном | `curl.exe -i -b cookies.txt -H "X-CSRF-Token: <TOKEN>" -X POST "http://localhost:8000/api.php?resource=articles&action=publish&id=1"` | 200 |
| SQL-ін'єкція у фільтрі | `curl.exe -i "http://localhost:8000/api.php?resource=articles&author=%27%20OR%20%271%27%3D%271"` | 200, `"data": []` |
| Масив у `author` (GET) | `curl.exe -g -i "http://localhost:8000/api.php?resource=articles&author[]=x"` | 400 |
| Видалення через GET | `curl.exe -i "http://localhost:8000/delete.php?id=1"` | 405 |
| Видалення через POST без токена | `curl.exe -i -X POST "http://localhost:8000/delete.php" -d "id=1"` | 403 |
| Непідтримуваний метод | `curl.exe -i -X DELETE "http://localhost:8000/api.php?resource=articles&id=1"` | 405 |
| Невідомий ресурс | `curl.exe -i "http://localhost:8000/api.php?resource=books"` | 404 |

**Демонстрація CSRF-атаки в браузері:**

1. Відкрийте `http://localhost:8000/index.php` — створиться сесія із токеном.
2. Відкрийте шкідливу сторінку: `http://localhost:8000/demo/csrf_attack.html` (вбудований сервер) або `http://localhost/practicum08/demo/csrf_attack.html` (XAMPP).
3. Натисніть будь-яку кнопку — застосунок має показати `403 — Недійсний CSRF-токен`, а список статей — лишитися незмінним.

**Перевірка обробки помилок:** зупиніть MySQL у XAMPP і відкрийте `index.php` — має з'явитися сторінка «Щось пішло не так» без жодних технічних подробиць; текст помилки дивіться в логу (див. розділ про запуск).

## Підготовка до захисту курсу (усний виступ 3–5 хв)

Короткий план, що розповісти:

1. **Що реалізовано (1 хв).** Блог/CMS для статей, який розвивався вісім практикумів: PHP-структури й виведення (№1) → ООП із класами `Article`, `FeaturedArticle`, `Blog` (№3) → база MySQL і CRUD через PDO (№4) → AJAX і JSON (№5) → власний API з маршрутизацією й кодами статусу (№6) → профілювання й оптимізація: індекс, `GROUP BY` замість N+1, кеш (№7) → аудит безпеки (№8).
2. **Ключові рішення (1–2 хв).** Репозиторій `ArticleRepository` із підготовленими запитами; єдина точка входу API та єдиний формат відповіді `{success, data|error}`; спільна валідація `validateArticleInput()` для форм і API; кеш із явною інвалідацією при зміні даних.
3. **Які вразливості знайдено й усунено (1–2 хв).** CSRF (усі POST без токена) → токен у сесії та `hash_equals()`; валідація (масив у полі, відсутні ліміти довжини) → серверна валідація; GET-дії (`seed.php`) → POST-only; відкриті помилки (`display_errors`, `getMessage()`) → лог і загальне повідомлення; крихкий інлайновий JavaScript → `data-confirm` і CSP. SQL-ін'єкцій не знайдено — завдяки підготовленим запитам із практикуму №4.
4. **Обмеження й висновок (до 30 с).** У застосунку немає автентифікації й ролей, тому токен захищає від підробки запиту з чужої сторінки, але не від прямого доступу; наступні кроки — користувачі, права доступу, HTTPS і обмеження частоти запитів.

Перед захистом переконайтеся, що застосунок запускається обома способами, а в `live.php` працюють пошук і додавання (це перевіряє зв'язку HTML + JavaScript + API + CSRF одночасно).

## Висновок

У ході аудиту застосунку практикумів №1–7 перевірено три класи вразливостей і суміжні прогалини: SQL-ін'єкцій не знайдено, а CSRF, прогалини серверної валідації, дії за GET і витік технічних помилок усунено; захист від XSS посилено (єдине екранування, відмова від інлайнового JavaScript, Content-Security-Policy). Підсумковий застосунок об'єднує всі вісім практикумів і підтримує вимоги безпеки: підготовлені запити, екранування виводу, CSRF-токени, серверну валідацію, POST для змін даних і безпечну обробку помилок.
