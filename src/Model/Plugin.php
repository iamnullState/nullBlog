<?php

declare(strict_types=1);

namespace App\Model;

use App\Core\Model;

class Plugin extends Model
{
    protected static string $table = 'plugins';

    protected static array $fillable = [
        'slug',
        'name',
        'version',
        'status',
        'installed_at',
    ];

    /**
     * @return array<string, mixed>|null
     */
    public static function findBySlug(string $slug): ?array
    {
        return static::findBy('slug', $slug);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function active(): array
    {
        return static::where('status', 'active', 'name', 'ASC');
    }
}
