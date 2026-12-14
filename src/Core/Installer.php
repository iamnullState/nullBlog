<?php

declare(strict_types=1);

namespace App\Core;

use App\Config\Database;
use App\Config\Schema;
use App\Model\Category;
use App\Model\Post;
use App\Model\Setting;
use App\Model\Tag;
use App\Model\User;
use RuntimeException;

class Installer
{
    public static function lockFile(): string
    {
        return STORAGE_PATH . '/installed.lock';
    }

    /**
     * Check whether initial installation has already been completed.
     */
    public static function isInstalled(): bool
    {
        return is_file(self::lockFile());
    }

    /**
     * Validate install wizard form input.
     *
     * @param array<string, mixed> $input
     * @return array<int, string> List of validation error messages
     */
    public static function validate(array $input): array
    {
        $errors = [];

        $host = trim((string) ($input['db_host'] ?? ''));
        $port = (int) ($input['db_port'] ?? 0);
        $dbName = trim((string) ($input['db_name'] ?? ''));
        $dbUser = trim((string) ($input['db_user'] ?? ''));
        $siteName = trim((string) ($input['site_name'] ?? ''));
        $adminUser = trim((string) ($input['admin_user'] ?? ''));
        $adminEmail = trim((string) ($input['admin_email'] ?? ''));
        $adminPass = (string) ($input['admin_pass'] ?? '');
        $adminPassConfirm = (string) ($input['admin_pass_confirm'] ?? '');

        if ($host === '' || preg_match('/[\r\n\x00]/', $host)) {
            $errors[] = 'Database host is required.';
        }

        if ($port < 1 || $port > 65535) {
            $errors[] = 'Database port must be between 1 and 65535.';
        }

        if (!preg_match('/^[a-zA-Z0-9_]{1,64}$/', $dbName)) {
            $errors[] = 'Database name must be 1-64 alphanumeric or underscore characters.';
        }

        if ($dbUser === '' || preg_match('/[\r\n\x00]/', $dbUser)) {
            $errors[] = 'Database username is required.';
        }

        if ($siteName === '' || strlen($siteName) > 100 || preg_match('/[\r\n\x00]/', $siteName)) {
            $errors[] = 'Site name is required (max 100 characters).';
        }

        if (!preg_match('/^[a-zA-Z0-9_-]{3,50}$/', $adminUser)) {
            $errors[] = 'Admin username must be 3-50 characters (letters, numbers, _, -).';
        }

        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'A valid admin email address is required.';
        }

        // Enforce OWASP password policy (OWASP ASVS §2.1)
        foreach (Password::validate($adminPass, $adminUser, $adminEmail) as $pwErr) {
            $errors[] = $pwErr;
        }

        if ($adminPass !== $adminPassConfirm) {
            $errors[] = 'Admin password confirmation does not match.';
        }

        return $errors;
    }

    /**
     * Execute installation: create database (optional), create tables, seed data, write .env, and lock.
     *
     * @param array<string, mixed> $input
     * @return array{steps: array<int, string>}
     */
    public static function run(array $input): array
    {
        if (self::isInstalled()) {
            throw new RuntimeException('Application is already installed.');
        }

        $steps = [];

        $dbConfig = [
            'host'    => trim((string) $input['db_host']),
            'port'    => (string) (int) $input['db_port'],
            'name'    => trim((string) $input['db_name']),
            'user'    => trim((string) $input['db_user']),
            'pass'    => (string) ($input['db_pass'] ?? ''),
            'charset' => 'utf8mb4',
        ];

        $createDb = !empty($input['create_db']);
        $seedSample = !empty($input['seed_sample']);
        $siteName = trim((string) $input['site_name']);
        $adminUser = trim((string) $input['admin_user']);
        $adminEmail = trim((string) $input['admin_email']);
        $adminPass = (string) $input['admin_pass'];

        // 1. Optionally create database via server-level PDO connection
        if ($createDb) {
            $serverPdo = Database::serverConnection($dbConfig);
            $safeDb = '`' . $dbConfig['name'] . '`';
            $serverPdo->exec(
                "CREATE DATABASE IF NOT EXISTS {$safeDb} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
            );
            $steps[] = "Verified/created database '{$dbConfig['name']}'.";
        }

        // 2. Connect to target database and create/upgrade schema tables
        Database::configure($dbConfig);
        $pdo = Database::connection();
        Schema::migrate($pdo);
        $steps[] = 'Created/verified database tables (users, categories, tags, media, posts, post_tags, post_media, settings, plugins).';

        // 3. Ensure APP_KEY is available before hashing admin password
        $appKey = trim((string) env('APP_KEY', ''));
        if (!AppKey::isConfigured()) {
            $appKey = AppKey::generate();
            $_ENV['APP_KEY'] = $appKey;
            $_SERVER['APP_KEY'] = $appKey;
            putenv("APP_KEY={$appKey}");
            $steps[] = 'Generated 256-bit APP_KEY.';
        }

        // 4. Seed admin user via ORM using APP_KEY-peppered OWASP Argon2id hash
        $passwordHash = Password::hash($adminPass);
        $existingAdmin = User::findByUsername($adminUser);
        if ($existingAdmin === null) {
            $adminId = User::create([
                'username'      => $adminUser,
                'email'         => $adminEmail,
                'password_hash' => $passwordHash,
                'role'          => 'admin',
            ]);
            $steps[] = "Created admin user '{$adminUser}'.";
        } else {
            $adminId = (int) $existingAdmin['id'];
            $steps[] = "Admin user '{$adminUser}' already exists; kept existing record.";
        }

        // 4. Seed default settings via ORM
        Setting::setValue('site_name', $siteName);
        Setting::setValue('active_theme', 'default');
        $steps[] = 'Seeded site settings.';

        // 5. Seed default categories and tags
        $generalCat = Category::findBySlug('general');
        $generalCatId = $generalCat !== null
            ? (int) $generalCat['id']
            : Category::create([
                'name'        => 'General',
                'slug'        => 'general',
                'description' => 'General blog updates and announcements.',
            ]);

        $techCat = Category::findBySlug('tech');
        $techCatId = $techCat !== null
            ? (int) $techCat['id']
            : Category::create([
                'name'        => 'Tech',
                'slug'        => 'tech',
                'description' => 'Development notes, PHP, and web engineering.',
            ]);

        $tagIds = [];
        foreach (['php' => 'PHP', 'blog' => 'Blog', 'themes' => 'Themes'] as $tSlug => $tName) {
            $existingTag = Tag::findBySlug($tSlug);
            $tagIds[$tSlug] = $existingTag !== null
                ? (int) $existingTag['id']
                : Tag::create(['name' => $tName, 'slug' => $tSlug]);
        }
        $steps[] = 'Seeded default categories and tags.';

        // 6. Optionally seed sample blog posts via ORM (24-hour timestamps)
        if ($seedSample && Post::count() === 0) {
            $now = date('Y-m-d H:i:s');
            $firstId = Post::create([
                'user_id'      => $adminId,
                'category_id'  => $generalCatId,
                'title'        => 'Welcome to ' . $siteName,
                'subject'      => 'Getting Started',
                'slug'         => 'welcome-to-nullblog',
                'sub_content'  => 'Your new blog is installed and ready to write.',
                'content'      => "Welcome to {$siteName}.\n\nThis sample post was seeded by the first-time install wizard using the PDO-backed ORM. Sign in to /admin to manage themes and configure your blog.",
                'status'       => 'published',
                'published_at' => $now,
            ]);
            Tag::syncForPost($firstId, [$tagIds['blog'], $tagIds['php']]);

            $secondId = Post::create([
                'user_id'      => $adminId,
                'category_id'  => $techCatId,
                'title'        => 'Themes and Light/Dark Mode',
                'subject'      => 'Frontend Customization',
                'slug'         => 'themes-and-dark-mode',
                'sub_content'  => 'Switch between Default and Retro themes or toggle dark mode anytime.',
                'content'      => "nullBlog supports swappable frontend themes with template overrides while keeping the backend admin UI static.\n\nTry switching between the Default and Retro themes or toggling dark mode from /admin/settings?tab=blog.",
                'status'       => 'published',
                'published_at' => $now,
            ]);
            Tag::syncForPost($secondId, [$tagIds['themes'], $tagIds['php']]);

            $steps[] = 'Seeded 2 sample blog posts with categories and tags.';
        }

        // 7. Write .env file with restrictive permissions (0600)
        self::writeEnvFile($siteName, $dbConfig, $adminUser, $passwordHash, $appKey);
        $steps[] = 'Updated .env configuration.';

        // 8. Create install lock file so /install cannot be re-run
        if (!is_dir(STORAGE_PATH)) {
            mkdir(STORAGE_PATH, 0750, true);
        }
        file_put_contents(self::lockFile(), date('c') . PHP_EOL, LOCK_EX);
        $steps[] = 'Locked installer (storage/installed.lock).';

        return ['steps' => $steps];
    }

    /**
     * @param array<string, string> $db
     */
    private static function writeEnvFile(
        string $siteName,
        array $db,
        string $adminUser,
        string $passwordHash,
        string $appKey
    ): void {
        $escape = static function (string $val): string {
            $clean = str_replace(["\r", "\n", "\0"], '', $val);
            return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $clean) . '"';
        };

        $content = implode("\n", [
            'APP_NAME=' . $escape($siteName),
            'APP_ENV=' . (string) env('APP_ENV', 'development'),
            'APP_DEBUG=' . (string) env('APP_DEBUG', 'false'),
            'APP_THEME=default',
            'APP_KEY=' . str_replace(["\r", "\n", "\0"], '', $appKey),
            '',
            'DB_HOST=' . $escape($db['host']),
            'DB_PORT=' . $db['port'],
            'DB_NAME=' . $escape($db['name']),
            'DB_USER=' . $escape($db['user']),
            'DB_PASS=' . $escape($db['pass']),
            'DB_CHARSET=utf8mb4',
            '',
            'SESSION_LIFETIME=' . (string) env('SESSION_LIFETIME', '1800'),
            'MEDIA_MAX_BYTES=' . (string) env('MEDIA_MAX_BYTES', '10485760'),
            'ADMIN_USER=' . $escape($adminUser),
            "ADMIN_PASSWORD_HASH='" . str_replace("'", '', $passwordHash) . "'",
            '',
        ]);

        $envPath = ROOT_PATH . '/.env';
        file_put_contents($envPath, $content, LOCK_EX);
        @chmod($envPath, 0600);
    }
}
