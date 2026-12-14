<?php

declare(strict_types=1);

namespace App\Model;

use App\Core\Model;

class Category extends Model
{
    protected static string $table = 'categories';

    protected static array $fillable = [
        'name',
        'slug',
        'description',
    ];

    /**
     * Find a category by its URL slug.
     *
     * @return array<string, mixed>|null
     */
    public static function findBySlug(string $slug): ?array
    {
        return static::findBy('slug', $slug);
    }
}
