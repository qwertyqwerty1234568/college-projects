-- Схема базы данных для туристической компании «КомфортОтдых»
-- СУБД: MySQL 8.0+ / MariaDB 10.6+ (InnoDB, utf8mb4, 3NF)

CREATE DATABASE IF NOT EXISTS komfort_otdyh
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE komfort_otdyh;

-- 1. Страны (справочник направлений)
CREATE TABLE IF NOT EXISTS countries (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Уникальный идентификатор страны',
    name VARCHAR(120) NOT NULL COMMENT 'Название страны на русском языке',
    code CHAR(2) NOT NULL COMMENT 'Код страны ISO 3166-1 alpha-2',
    continent VARCHAR(60) NOT NULL COMMENT 'Континент / регион',
    visa_required TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Требуется ли виза (0 — нет, 1 — да)',
    currency VARCHAR(5) NOT NULL COMMENT 'Код валюты ISO 4217',
    capital VARCHAR(120) NULL COMMENT 'Столица',
    description TEXT NULL COMMENT 'Краткое описание направления',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Дата создания записи',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Дата обновления записи',
    PRIMARY KEY (id),
    UNIQUE KEY uq_countries_name (name),
    UNIQUE KEY uq_countries_code (code),
    KEY idx_countries_continent (continent),
    KEY idx_countries_visa (visa_required),
    CONSTRAINT chk_countries_code_len CHECK (CHAR_LENGTH(code) = 2),
    CONSTRAINT chk_countries_visa CHECK (visa_required IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Справочник стран';

-- 2. Клиенты
CREATE TABLE IF NOT EXISTS clients (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Уникальный идентификатор клиента',
    full_name VARCHAR(180) NOT NULL COMMENT 'ФИО клиента',
    email VARCHAR(160) NOT NULL COMMENT 'Электронная почта',
    phone VARCHAR(40) NOT NULL COMMENT 'Номер телефона',
    passport_number VARCHAR(40) NOT NULL COMMENT 'Серия и номер паспорта',
    birth_date DATE NULL COMMENT 'Дата рождения',
    city VARCHAR(100) NULL COMMENT 'Город проживания',
    notes TEXT NULL COMMENT 'Примечания менеджера',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Дата регистрации',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Дата обновления',
    PRIMARY KEY (id),
    UNIQUE KEY uq_clients_email (email),
    UNIQUE KEY uq_clients_passport (passport_number),
    KEY idx_clients_city (city),
    KEY idx_clients_full_name (full_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Клиенты компании';

-- 3. Туры
CREATE TABLE IF NOT EXISTS tours (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Уникальный идентификатор тура',
    country_id INT UNSIGNED NOT NULL COMMENT 'Ссылка на страну',
    title VARCHAR(200) NOT NULL COMMENT 'Название тура',
    description TEXT NULL COMMENT 'Подробное описание программы',
    price DECIMAL(12, 2) NOT NULL COMMENT 'Стоимость за 1 человека (руб.)',
    duration_days INT UNSIGNED NOT NULL COMMENT 'Длительность в днях',
    start_date DATE NOT NULL COMMENT 'Дата начала тура',
    end_date DATE NOT NULL COMMENT 'Дата окончания тура',
    hotel_name VARCHAR(160) NULL COMMENT 'Название отеля',
    hotel_rating TINYINT UNSIGNED NULL COMMENT 'Категория отеля (1–5 звёзд)',
    max_participants INT UNSIGNED NOT NULL COMMENT 'Максимум участников',
    available_spots INT UNSIGNED NOT NULL COMMENT 'Свободные места',
    status ENUM('active', 'draft', 'sold_out', 'archived') NOT NULL DEFAULT 'active' COMMENT 'Статус тура',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Дата создания',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Дата обновления',
    PRIMARY KEY (id),
    KEY idx_tours_country_id (country_id),
    KEY idx_tours_status (status),
    KEY idx_tours_price (price),
    KEY idx_tours_start_date (start_date),
    KEY idx_tours_hotel_rating (hotel_rating),
    CONSTRAINT fk_tours_country FOREIGN KEY (country_id)
        REFERENCES countries(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_tours_price CHECK (price > 0),
    CONSTRAINT chk_tours_duration CHECK (duration_days > 0),
    CONSTRAINT chk_tours_dates CHECK (end_date >= start_date),
    CONSTRAINT chk_tours_rating CHECK (hotel_rating IS NULL OR (hotel_rating BETWEEN 1 AND 5)),
    CONSTRAINT chk_tours_max_participants CHECK (max_participants > 0),
    CONSTRAINT chk_tours_available_spots CHECK (available_spots <= max_participants)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Каталог туров';

-- 4. Бронирования
CREATE TABLE IF NOT EXISTS bookings (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Уникальный идентификатор бронирования',
    client_id INT UNSIGNED NOT NULL COMMENT 'Ссылка на клиента',
    tour_id INT UNSIGNED NOT NULL COMMENT 'Ссылка на тур',
    persons_count INT UNSIGNED NOT NULL COMMENT 'Количество туристов',
    total_price DECIMAL(12, 2) NOT NULL COMMENT 'Итоговая стоимость (руб.)',
    status ENUM('pending', 'confirmed', 'paid', 'cancelled') NOT NULL DEFAULT 'pending' COMMENT 'Статус бронирования',
    notes TEXT NULL COMMENT 'Комментарий к бронированию',
    booked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Дата и время бронирования',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Дата обновления',
    PRIMARY KEY (id),
    KEY idx_bookings_client_id (client_id),
    KEY idx_bookings_tour_id (tour_id),
    KEY idx_bookings_status (status),
    KEY idx_bookings_booked_at (booked_at),
    CONSTRAINT fk_bookings_client FOREIGN KEY (client_id)
        REFERENCES clients(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_bookings_tour FOREIGN KEY (tour_id)
        REFERENCES tours(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_bookings_persons CHECK (persons_count > 0),
    CONSTRAINT chk_bookings_total_price CHECK (total_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Бронирования туров клиентами';
