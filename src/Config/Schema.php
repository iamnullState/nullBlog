<?php

declare(strict_types=1);

namespace App\Config;

use PDO;

class Schema
{
    /**
     * Create or safely upgrade all application tables using PDO.
     *
     * Timestamps use DATETIME in 24-hour format (YYYY-MM-DD HH:MM:SS).
     *
     * @return array<int, string> Summary of applied schema operations
     */
    public static function migrate(PDO $pdo): array
    {
        $log = [];

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS `users` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `username` VARCHAR(50) NOT NULL UNIQUE,
                `email` VARCHAR(255) NOT NULL UNIQUE,
                `password_hash` VARCHAR(255) NOT NULL,
                `role` VARCHAR(20) NOT NULL DEFAULT \'admin\',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $log[] = 'Verified table: users';

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS `categories` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(100) NOT NULL UNIQUE,
                `slug` VARCHAR(120) NOT NULL UNIQUE,
                `description` TEXT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $log[] = 'Verified table: categories';

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS `tags` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(100) NOT NULL UNIQUE,
                `slug` VARCHAR(120) NOT NULL UNIQUE,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $log[] = 'Verified table: tags';

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS `media` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT UNSIGNED NULL,
                `filename` VARCHAR(100) NOT NULL UNIQUE,
                `relative_path` VARCHAR(255) NOT NULL,
                `mime_type` VARCHAR(50) NOT NULL DEFAULT \'image/webp\',
                `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
                `width` INT UNSIGNED NOT NULL DEFAULT 0,
                `height` INT UNSIGNED NOT NULL DEFAULT 0,
                `alt_text` VARCHAR(255) NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_media_created` (`created_at`),
                CONSTRAINT `fk_media_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $log[] = 'Verified table: media';

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS `posts` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT UNSIGNED NULL,
                `category_id` INT UNSIGNED NULL,
                `featured_media_id` INT UNSIGNED NULL,
                `title` VARCHAR(255) NOT NULL,
                `subject` VARCHAR(255) NULL,
                `slug` VARCHAR(120) NOT NULL UNIQUE,
                `sub_content` TEXT NULL,
                `content` LONGTEXT NOT NULL,
                `content_format` VARCHAR(20) NOT NULL DEFAULT \'markdown\',
                `status` VARCHAR(20) NOT NULL DEFAULT \'draft\',
                `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
                `published_at` DATETIME NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_posts_status_created` (`status`, `created_at`),
                INDEX `idx_posts_pinned_status` (`is_pinned`, `status`, `created_at`),
                INDEX `idx_posts_category` (`category_id`),
                INDEX `idx_posts_featured_media` (`featured_media_id`),
                CONSTRAINT `fk_posts_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
                CONSTRAINT `fk_posts_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL,
                CONSTRAINT `fk_posts_featured_media` FOREIGN KEY (`featured_media_id`) REFERENCES `media`(`id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $log[] = 'Verified table: posts';

        // Upgrade an existing posts table from earlier schema if needed
        foreach (self::upgradePostsTable($pdo) as $msg) {
            $log[] = $msg;
        }

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS `post_tags` (
                `post_id` INT UNSIGNED NOT NULL,
                `tag_id` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`post_id`, `tag_id`),
                INDEX `idx_post_tags_tag` (`tag_id`),
                CONSTRAINT `fk_post_tags_post` FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE,
                CONSTRAINT `fk_post_tags_tag` FOREIGN KEY (`tag_id`) REFERENCES `tags`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $log[] = 'Verified table: post_tags';

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS `post_media` (
                `post_id` INT UNSIGNED NOT NULL,
                `media_id` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`post_id`, `media_id`),
                INDEX `idx_post_media_media` (`media_id`),
                CONSTRAINT `fk_post_media_post` FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE,
                CONSTRAINT `fk_post_media_media` FOREIGN KEY (`media_id`) REFERENCES `media`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $log[] = 'Verified table: post_media';

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS `settings` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `setting_key` VARCHAR(100) NOT NULL UNIQUE,
                `setting_value` TEXT NULL,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $log[] = 'Verified table: settings';

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS `plugins` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `slug` VARCHAR(100) NOT NULL UNIQUE,
                `name` VARCHAR(150) NOT NULL,
                `version` VARCHAR(30) NOT NULL DEFAULT \'1.0.0\',
                `status` VARCHAR(20) NOT NULL DEFAULT \'inactive\',
                `installed_at` DATETIME NULL,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_plugins_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $log[] = 'Verified table: plugins';

        return $log;
    }

    /**
     * Safely add new columns to an existing posts table without losing data.
     *
     * @return array<int, string>
     */
    private static function upgradePostsTable(PDO $pdo): array
    {
        $log = [];
        $columns = self::getTableColumns($pdo, 'posts');

        if (!in_array('category_id', $columns, true)) {
            $pdo->exec('ALTER TABLE `posts` ADD COLUMN `category_id` INT UNSIGNED NULL AFTER `user_id`');
            $pdo->exec('ALTER TABLE `posts` ADD INDEX `idx_posts_category` (`category_id`)');
            $pdo->exec('ALTER TABLE `posts` ADD CONSTRAINT `fk_posts_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL');
            $log[] = 'Upgraded posts: added category_id column and foreign key';
        }

        if (!in_array('featured_media_id', $columns, true)) {
            $pdo->exec('ALTER TABLE `posts` ADD COLUMN `featured_media_id` INT UNSIGNED NULL AFTER `category_id`');
            $pdo->exec('ALTER TABLE `posts` ADD INDEX `idx_posts_featured_media` (`featured_media_id`)');
            $pdo->exec('ALTER TABLE `posts` ADD CONSTRAINT `fk_posts_featured_media` FOREIGN KEY (`featured_media_id`) REFERENCES `media`(`id`) ON DELETE SET NULL');
            $log[] = 'Upgraded posts: added featured_media_id column and foreign key';
        }

        if (!in_array('subject', $columns, true)) {
            $pdo->exec('ALTER TABLE `posts` ADD COLUMN `subject` VARCHAR(255) NULL AFTER `title`');
            $log[] = 'Upgraded posts: added subject column';
        }

        if (!in_array('sub_content', $columns, true)) {
            $pdo->exec('ALTER TABLE `posts` ADD COLUMN `sub_content` TEXT NULL AFTER `slug`');
            if (in_array('excerpt', $columns, true)) {
                $pdo->exec('UPDATE `posts` SET `sub_content` = `excerpt` WHERE `sub_content` IS NULL');
            }
            $log[] = 'Upgraded posts: added sub_content column';
        }

        if (!in_array('content', $columns, true)) {
            $pdo->exec('ALTER TABLE `posts` ADD COLUMN `content` LONGTEXT NOT NULL AFTER `sub_content`');
            if (in_array('body', $columns, true)) {
                $pdo->exec('UPDATE `posts` SET `content` = `body` WHERE `content` = \'\'');
            }
            $log[] = 'Upgraded posts: added content column';
        }

        if (!in_array('content_format', $columns, true)) {
            $pdo->exec('ALTER TABLE `posts` ADD COLUMN `content_format` VARCHAR(20) NOT NULL DEFAULT \'markdown\' AFTER `content`');
            $log[] = 'Upgraded posts: added content_format column';
        }

        if (!in_array('is_pinned', $columns, true)) {
            $pdo->exec('ALTER TABLE `posts` ADD COLUMN `is_pinned` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`');
            $pdo->exec('ALTER TABLE `posts` ADD INDEX `idx_posts_pinned_status` (`is_pinned`, `status`, `created_at`)');
            $log[] = 'Upgraded posts: added is_pinned column and index';
        }

        return $log;
    }

    /**
     * @return array<int, string>
     */
    private static function getTableColumns(PDO $pdo, string $table): array
    {
        $stmt = $pdo->prepare(
            'SELECT `COLUMN_NAME` FROM `INFORMATION_SCHEMA`.`COLUMNS`
             WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = :table'
        );
        $stmt->execute(['table' => $table]);

        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
}
