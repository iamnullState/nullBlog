<?php

declare(strict_types=1);

namespace App\Model;

use App\Core\Model;
use Throwable;

class Setting extends Model
{
    protected static string $table = 'settings';

    protected static array $fillable = [
        'setting_key',
        'setting_value',
    ];

    /** @var array<string, string>|null */
    private static ?array $cache = null;

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $row = static::findBy('setting_key', $key);

        return $row !== null ? (string) $row['setting_value'] : $default;
    }

    public static function setValue(string $key, string $value): void
    {
        $existing = static::findBy('setting_key', $key);
        if ($existing !== null) {
            static::update((int) $existing['id'], ['setting_value' => $value]);
        } else {
            static::create([
                'setting_key'   => $key,
                'setting_value' => $value,
            ]);
        }

        self::$cache = null;
    }

    /**
     * Load all site and admin profile settings with safe defaults.
     *
     * @return array<string, string>
     */
    public static function site(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $defaults = [
            'site_name'      => (string) env('APP_NAME', 'nullBlog'),
            'site_tagline'   => 'Old school blog with a touch of new school.',
            'home_view'      => 'landing',
            'editor_mode'    => 'markdown',
            'admin_avatar'   => '',
            'admin_about'    => '',
            'social_github'  => '',
            'social_bluesky' => '',
            'social_x'       => '',
            'social_email'   => '',
            'social_codepen'    => '',
            'social_website'    => '',
            'policy_data'       => '',
            'policy_use'        => '',
            'policy_contact'    => '',
            'policy_posted_at'  => '',
            'policy_revised_at' => '',
        ];

        try {
            $rows = static::all('id', 'ASC', 200);
            foreach ($rows as $row) {
                $k = (string) ($row['setting_key'] ?? '');
                if ($k !== '') {
                    $defaults[$k] = (string) ($row['setting_value'] ?? '');
                }
            }
        } catch (Throwable) {
            // Use defaults if DB/table is unavailable
        }

        return self::$cache = $defaults;
    }

    public static function clearCache(): void
    {
        self::$cache = null;
    }
}
