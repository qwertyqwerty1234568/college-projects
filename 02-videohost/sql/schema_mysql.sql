-- ПЛЁНКА — схема БД для MySQL 8+ / MariaDB
-- Файл нужен, если требуется показать структуру таблиц под MySQL / OpenServer.
-- По умолчанию проект работает на SQLite (storage/videohost.sqlite) и создаёт таблицы сам.

CREATE DATABASE IF NOT EXISTS `plenka`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `plenka`;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(32) NOT NULL UNIQUE,
    `display_name` VARCHAR(60) NOT NULL,
    `email` VARCHAR(120) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    `avatar_color` VARCHAR(16) NOT NULL DEFAULT '#D95D24',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `videos` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(120) NOT NULL,
    `description` TEXT NOT NULL,
    `category` VARCHAR(40) NOT NULL DEFAULT 'Документалистика',
    `video_file` VARCHAR(255) DEFAULT NULL,
    `video_mime` VARCHAR(64) DEFAULT NULL,
    `file_size` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `thumbnail_file` VARCHAR(255) DEFAULT NULL,
    `duration_sec` INT UNSIGNED NOT NULL DEFAULT 0,
    `views` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('active', 'age_18', 'hidden', 'blocked') NOT NULL DEFAULT 'active',
    `restriction_reason` VARCHAR(500) NOT NULL DEFAULT '',
    `restricted_by` INT UNSIGNED DEFAULT NULL,
    `restricted_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_videos_status` (`status`),
    INDEX `idx_videos_category` (`category`),
    INDEX `idx_videos_user_id` (`user_id`),
    CONSTRAINT `fk_videos_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_videos_moderator` FOREIGN KEY (`restricted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `video_reactions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `video_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `reaction` TINYINT NOT NULL COMMENT '1 = лайк, -1 = дизлайк',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_reaction_user_video` (`video_id`, `user_id`),
    INDEX `idx_reactions_video_id` (`video_id`),
    CONSTRAINT `fk_reactions_video` FOREIGN KEY (`video_id`) REFERENCES `videos` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_reactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `comments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `video_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `body` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_comments_video_id` (`video_id`),
    CONSTRAINT `fk_comments_video` FOREIGN KEY (`video_id`) REFERENCES `videos` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Демо-пользователи (пароли задаются через PHP password_hash(..., PASSWORD_DEFAULT)):
-- admin / admin123 (администратор, Кирилл Громов)
-- olga  / user123  (пользователь, Ольга Савченко)
-- denis / user123  (пользователь, Денис Лебедев)
