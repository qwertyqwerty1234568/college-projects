# Информационная система и REST API «КомфортОтдых»

Учебный проект информационной системы туристической компании **«КомфортОтдых»**: реляционная база данных (3NF), REST API на PHP 8.3 (SQLite, также приложена схема для MySQL 8) и веб-панель управления с формой для проверки API-запросов.

## Возможности

- **Страны (`countries`)**: ISO-коды, континенты, визовый режим, валюта, столицы и счётчик привязанных туров.
- **Клиенты (`clients`)**: контакты, паспортные данные, город и история бронирований клиента.
- **Туры (`tours`)**: привязка к стране, даты, длительность, отель и категория, стоимость, контроль свободных мест и статусы (`active`, `draft`, `sold_out`, `archived`).
- **Бронирования (`bookings`)**: операции создания, изменения и удаления выполняются в транзакциях — автоматически рассчитывается `total_price = price * persons_count`, списываются или возвращаются `available_spots`, а при достижении нуля свободных мест статус тура меняется на `sold_out`.
- **Статистика (`/api/stats`)**: выручка по подтверждённым и оплаченным броням, разбивка по странам и статусам, последние заявки.
- **Веб-панель и API-консоль**: просмотр и редактирование всех таблиц, а также встроенный клиент для отправки запросов к локальному REST API.
- **Документация**: спецификация `openapi.yaml` (OpenAPI 3.0.3) и коллекция `postman_collection.json` (Postman v2.1).

## ER-диаграмма базы данных (3NF)

```mermaid
erDiagram
    COUNTRIES ||--o{ TOURS : "has"
    CLIENTS ||--o{ BOOKINGS : "makes"
    TOURS ||--o{ BOOKINGS : "reserved_in"

    COUNTRIES {
        int id PK
        text name UK
        text code UK "ISO alpha-2"
        text continent
        int visa_required "0 or 1"
        text currency
        text capital
        text description
        text created_at
        text updated_at
    }

    CLIENTS {
        int id PK
        text full_name
        text email UK
        text phone
        text passport_number UK
        text birth_date
        text city
        text notes
        text created_at
        text updated_at
    }

    TOURS {
        int id PK
        int country_id FK "ON DELETE RESTRICT"
        text title
        text description
        real price "CHECK > 0"
        int duration_days "CHECK > 0"
        text start_date
        text end_date
        text hotel_name
        int hotel_rating "1..5"
        int max_participants "CHECK > 0"
        int available_spots "CHECK >= 0"
        text status "active|draft|sold_out|archived"
        text created_at
        text updated_at
    }

    BOOKINGS {
        int id PK
        int client_id FK "ON DELETE CASCADE"
        int tour_id FK "ON DELETE RESTRICT"
        int persons_count "CHECK > 0"
        real total_price
        text status "pending|confirmed|paid|cancelled"
        text notes
        text booked_at
        text updated_at
    }
```

## Структура проекта

```text
03-komfort-otdyh-api/
├── public/
│   ├── index.php              # Точка входа и маршрутизатор REST API
│   ├── index.html             # Веб-панель управления и API-консоль
│   └── assets/
│       ├── css/style.css      # Стили интерфейса
│       └── js/app.js          # Логика SPA, CRUD-форм и API-консоли
├── src/
│   ├── Database.php           # Подключение PDO SQLite и инициализация БД
│   ├── Response.php           # JSON-ответы и заголовки CORS
│   ├── Validator.php          # Валидация входных данных (ошибки 422)
│   └── Controllers/
│       ├── StatsController.php
│       ├── CountryController.php
│       ├── ClientController.php
│       ├── TourController.php
│       └── BookingController.php
├── sql/
│   ├── schema_sqlite.sql      # Схема для SQLite 3 (индексы, CHECK, триггеры)
│   ├── schema_mysql.sql       # Эквивалентная схема для MySQL 8.0+ (InnoDB)
│   └── seed.sql               # Тестовые данные (8 стран, 10 клиентов, 12 туров, 8 броней)
├── storage/                   # Создаётся автоматически (komfort_otdyh.sqlite)
├── openapi.yaml               # Спецификация OpenAPI 3.0.3
├── postman_collection.json    # Коллекция Postman v2.1
├── start.bat                  # Скрипт запуска на Windows (порт 8083)
└── README.md
```

## Формат ответов REST API

Успешный ответ:
```json
{
  "data": { ... },
  "meta": {
    "page": 1,
    "limit": 20,
    "total": 12,
    "pages": 1
  }
}
```

Ответ с ошибкой (`400`, `404`, `409`, `422`, `500`):
```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Ошибка валидации данных страны.",
    "details": {
      "fields": {
        "code": ["Код страны должен состоять ровно из 2 латинских букв (например, ES, VN, NO)."]
      }
    }
  }
}
```

## Эндпоинты API

| Метод | Маршрут | Описание |
|---|---|---|
| `GET` | `/api/health` | Проверка доступности API и базы данных |
| `GET` | `/api/stats` | Сводные показатели, выручка, статистика по странам и последние брони |
| `GET` | `/api/countries` | Список стран (`q`, `continent`, `visa_required`, `sort`, `page`, `limit`) |
| `GET` | `/api/countries/{id}` | Страна и список её туров |
| `POST` | `/api/countries` | Добавить страну (`201`, `409` дубликат, `422` ошибка валидации) |
| `PUT` / `PATCH` | `/api/countries/{id}` | Обновить страну |
| `DELETE` | `/api/countries/{id}` | Удалить страну (`409`, если привязаны туры) |
| `GET` | `/api/clients` | Список клиентов (`q`, `city`, `sort`, `page`, `limit`) |
| `GET` | `/api/clients/{id}` | Клиент и история его бронирований |
| `POST` | `/api/clients` | Создать клиента (`409` дубликат email или паспорта) |
| `PUT` / `PATCH` | `/api/clients/{id}` | Обновить клиента |
| `DELETE` | `/api/clients/{id}` | Удалить клиента (с возвратом мест по активным броням) |
| `GET` | `/api/tours` | Список туров (`q`, `country_id`, `status`, `min_price`, `max_price`, `hotel_rating`, `date_from`, `sort`, `page`, `limit`) |
| `GET` | `/api/tours/{id}` | Карточка тура с данными страны |
| `POST` | `/api/tours` | Создать тур |
| `PUT` / `PATCH` | `/api/tours/{id}` | Обновить тур |
| `DELETE` | `/api/tours/{id}` | Удалить тур (`409`, если есть бронирования) |
| `GET` | `/api/bookings` | Список бронирований (`client_id`, `tour_id`, `status`, `page`, `limit`) |
| `GET` | `/api/bookings/{id}` | Карточка бронирования (клиент, тур, страна) |
| `POST` | `/api/bookings` | Создать бронирование в транзакции (расчёт суммы и списание мест) |
| `PUT` / `PATCH` | `/api/bookings/{id}` | Обновить бронирование (отмена возвращает места, восстановление списывает) |
| `DELETE` | `/api/bookings/{id}` | Удалить бронирование (возврат мест для активных) |

## Тестовые данные (`sql/seed.sql`)

- **8 стран**: Испания (`ES`), Вьетнам (`VN`), Норвегия (`NO`), Марокко (`MA`), Португалия (`PT`), Узбекистан (`UZ`), Мексика (`MX`), Черногория (`ME`).
- **10 клиентов**: из Казани, Екатеринбурга, Новосибирска, Калининграда, Краснодара, Перми, Тюмени, Воронежа, Нижнего Новгорода и Омска.
- **12 туров** (2027 г.): 10 `active`, 1 `sold_out` (*Тромсё: северное сияние и китовое сафари*, 0 / 8 мест), 1 `draft` (*Канкун, Ривьера-Майя и Чичен-Ица*).
- **8 бронирований**: 3 `paid` (`1 752 000 ₽`), 2 `confirmed` (`1 402 000 ₽`), 2 `pending` (`508 000 ₽`), 1 `cancelled` (`358 000 ₽`, места возвращены). Суммарная подтверждённая выручка: **`3 154 000 ₽`**, свободных мест в активных турах: **`129`**.

## Примеры запросов (`curl`)

```bash
# Проверка состояния сервиса
curl http://127.0.0.1:8083/api/health

# Поиск стран по кириллице (Испания)
curl "http://127.0.0.1:8083/api/countries?q=исп"

# Поиск безвизовых стран
curl "http://127.0.0.1:8083/api/countries?visa_required=0&q=вьет"

# Фильтр активных туров по цене
curl "http://127.0.0.1:8083/api/tours?status=active&min_price=100000&max_price=200000&sort=price"

# Создание бронирования
curl -X POST http://127.0.0.1:8083/api/bookings \
  -H "Content-Type: application/json" \
  -d '{"client_id":9,"tour_id":4,"persons_count":2,"status":"confirmed","notes":"Через curl"}'

# Отмена бронирования (места вернутся в тур)
curl -X PATCH http://127.0.0.1:8083/api/bookings/9 \
  -H "Content-Type: application/json" \
  -d '{"status":"cancelled"}'
```

## Запуск

### Вариант 1 — Windows (`start.bat`, SQLite)
Запустите `start.bat`. Скрипт найдёт установленный PHP или портативный `..\_tools\php\php.exe`, поднимет встроенный сервер на `http://127.0.0.1:8083` и откроет браузер. Чтобы запустить сервер без автоматического открытия браузера, передайте флаг `--no-browser`:

```powershell
.\start.bat --no-browser
```

База данных `storage/komfort_otdyh.sqlite` создаётся и заполняется данными из `sql/seed.sql` автоматически при первом обращении к API.

### Вариант 2 — напрямую через PHP
```powershell
..\_tools\php\php.exe -S 127.0.0.1:8083 -t public public/index.php
```

### Вариант 3 — MySQL 8.0 / OpenServer
1. Импортируйте схему `sql/schema_mysql.sql`:
   ```bash
   mysql -u root -p < sql/schema_mysql.sql
   ```
2. Загрузите тестовые данные:
   ```bash
   mysql -u root -p komfort_otdyh < sql/seed.sql
   ```
3. Для работы API с MySQL замените DSN в `src/Database.php` на `mysql:host=127.0.0.1;dbname=komfort_otdyh;charset=utf8mb4` и замените `lower_utf8(x)` в SQL-запросах на `LOWER(x)` (регистронезависимый поиск обеспечивается collation `utf8mb4_unicode_ci`).
