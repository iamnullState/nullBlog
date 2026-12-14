<?php

declare(strict_types=1);

namespace App\Model;

use App\Core\Model;

class User extends Model
{
    protected static string $table = 'users';

    protected static array $fillable = [
        'username',
        'email',
        'password_hash',
        'role',
    ];

    /**
     * Find a user by username.
     *
     * @return array<string, mixed>|null
     */
    public static function findByUsername(string $username): ?array
    {
        return static::findBy('username', $username);
    }
}
