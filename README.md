# Учебные проекты

Четыре практических проекта на HTML/CSS/JS, PHP 8.3 (SQLite) и WordPress. В локальной сборке для удобства запуска без установки лежит портативный PHP (`_tools/`), в репозиторий он не включается — подойдёт любой PHP 8.1+ с расширениями `pdo_sqlite`, `sqlite3`, `mbstring`, `fileinfo`.

## Состав

| Папка | Проект | Стек | Запуск |
| --- | --- | --- | --- |
| [`01-studiokiss-wp/`](01-studiokiss-wp/) | Сайт фотостудии «StudioKiss» | WordPress (тема), HTML/CSS/JS | `01-studiokiss-wp/preview/index.html` или установить `StudioKiss.zip` в WP |
| [`02-videohost/`](02-videohost/) | Видеохостинг «ПЛЁНКА» | PHP 8.3, SQLite, JS | `02-videohost/start.bat` → `http://127.0.0.1:8082` |
| [`03-komfort-otdyh-api/`](03-komfort-otdyh-api/) | БД и REST API «КомфортОтдых» | PHP 8.3, SQLite, OpenAPI, Postman | `03-komfort-otdyh-api/start.bat` → `http://127.0.0.1:8083` |
| [`04-platformer-game/`](04-platformer-game/) | Платформер «СТАЛЬ И ИСКРА» | HTML5 Canvas, JS, Web Audio | `04-platformer-game/index.html` |

На Windows при наличии `_tools/php/php.exe` все четыре проекта можно запустить сразу через `start_all.bat`.

## Кратко по каждому проекту

### 1. Фотостудия «StudioKiss» (`01-studiokiss-wp/`)
- Тема WordPress (`StudioKiss/` и готовый архив `StudioKiss.zip` с прямыми слэшами `/` для Windows и Linux).
- Статическое превью без WordPress: `preview/index.html` (главная, услуги с фильтрацией, контакты, залы).
- Адрес и данные в шаблоне: СПб, ул. Некрасова, д. 39Б; `+7 (812) 604-28-15`; залы «КОНТРАСТ», «МОНО», «ВОЗДУХ».

### 2. Видеохостинг «ПЛЁНКА» (`02-videohost/`)
- Регистрация, вход/выход, роли (`guest`, `user`, `admin`), загрузка видео (MP4/WebM/OGG) и обложек, стриминг с поддержкой `Range` (HTTP 206), лайки/дизлайки, комментарии с экранированием XSS, админ-панель и статусы роликов (`active`, `age_18`, `hidden`, `blocked`).
- Тестовые аккаунты (создаются автоматически при первом запуске):
  - `admin` / `admin123` — администратор (Кирилл Громов)
  - `olga` / `user123` — пользователь (Ольга Савченко)
  - `denis` / `user123` — пользователь (Денис Лебедев)
- Дополнительно есть схема для MySQL: `02-videohost/sql/schema_mysql.sql`.

### 3. БД и REST API «КомфортОтдых» (`03-komfort-otdyh-api/`)
- REST API на PHP + SQLite для турфирмы (страны, клиенты, туры, бронирования, статистика) и веб-панель с консолью запросов.
- В базе изначально 8 стран (`ES`, `VN`, `NO`, `MA`, `PT`, `UZ`, `MX`, `ME`), 10 клиентов, 12 туров и 8 броней (сумма подтверждённых/оплаченных — `3 154 000 ₽`).
- Спецификация и схемы: `openapi.yaml`, `postman_collection.json`, `sql/schema_sqlite.sql`, `sql/schema_mysql.sql`, `sql/seed.sql`.

### 4. Платформер «СТАЛЬ И ИСКРА» (`04-platformer-game/`)
- Браузерный 2D-платформер без внешних библиотек и сборки.
- Три уровня (*SEC-01 Медные Террасы*, *SEC-02 Стеклянный Акведук*, *SEC-03 Башня Часовщика*), три типа врагов, сохранения прогресса в `localStorage` и процедурный звук через Web Audio API.
