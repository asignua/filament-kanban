<?php

declare(strict_types=1);

namespace Asignua\FilamentKanban\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Record keys are integers, UUIDs or ULIDs. A database can hand an integer key back as "42" and the browser always
 * sends keys as strings, so keys are compared as strings and never cast to int.
 */
final class Keys
{
    /**
     * Two keys name the same record.
     */
    public static function same(int|string|null $a, int|string|null $b): bool
    {
        return $a !== null && $b !== null && (string) $a === (string) $b;
    }

    /**
     * A usable key from outside (the browser, action arguments): an int for a whole positive number, a non-empty
     * string (UUID / ULID / any string key) as is; null for anything else.
     */
    public static function normalize(mixed $id): int|string|null
    {
        if (is_int($id)) {
            return $id > 0 ? $id : null;
        }

        if (!is_string($id)) {
            return null;
        }

        $id = trim($id);

        if ($id === '') {
            return null;
        }

        if (ctype_digit($id)) {
            return (int) $id > 0 && strlen($id) < 19 ? (int) $id : $id;
        }

        return strlen($id) <= 64 ? $id : null;
    }

    /**
     * A key from outside that can be a key of this model, or null: with an integer key only whole numbers count, so
     * a stray string never reaches an integer column (PostgreSQL would fail the query).
     */
    public static function forModel(Model $model, mixed $id): int|string|null
    {
        $id = self::normalize($id);

        return $id === null || (is_string($id) && self::hasIntegerKey($model)) ? null : $id;
    }

    public static function hasIntegerKey(Model $model): bool
    {
        return in_array($model->getKeyType(), ['int', 'integer'], true);
    }
}
