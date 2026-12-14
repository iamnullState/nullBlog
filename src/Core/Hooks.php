<?php

declare(strict_types=1);

namespace App\Core;

class Hooks
{
    /** @var array<string, array<int, array<int, callable>>> */
    private static array $actions = [];

    /** @var array<string, array<int, array<int, callable>>> */
    private static array $filters = [];

    public static function addAction(string $event, callable $callback, int $priority = 10): void
    {
        self::$actions[$event][$priority][] = $callback;
    }

    public static function doAction(string $event, mixed ...$args): void
    {
        if (empty(self::$actions[$event])) {
            return;
        }

        $priorities = self::$actions[$event];
        ksort($priorities);

        foreach ($priorities as $callbacks) {
            foreach ($callbacks as $cb) {
                $cb(...$args);
            }
        }
    }

    public static function addFilter(string $event, callable $callback, int $priority = 10): void
    {
        self::$filters[$event][$priority][] = $callback;
    }

    public static function applyFilter(string $event, mixed $value, mixed ...$args): mixed
    {
        if (empty(self::$filters[$event])) {
            return $value;
        }

        $priorities = self::$filters[$event];
        ksort($priorities);

        foreach ($priorities as $callbacks) {
            foreach ($callbacks as $cb) {
                $value = $cb($value, ...$args);
            }
        }

        return $value;
    }

    public static function clear(): void
    {
        self::$actions = [];
        self::$filters = [];
    }
}
