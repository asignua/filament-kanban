<?php

declare(strict_types=1);

namespace Asignua\FilamentKanban\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Record keys are integers, UUIDs, ULIDs or any string. A database can hand an integer key back as "42" and the
 * browser always sends keys as strings, so keys are compared as strings, and a string becomes an int only when it is
 * the canonical form of one ("42", not "042") — or, with forModel(), only when the model has an integer key.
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
     * A stored or outside key, without knowing the model (reading a key back from a string column): an int for the
     * canonical form of an integer within PHP_INT_MAX ("42", "0"), any other non-empty string ("000123", a UUID / ULID,
     * a number too big for an int) as is; null for anything else. To look a record up use forModel() — "42" of a
     * string-keyed model must stay "42".
     */
    public static function normalize(mixed $id): int|string|null
    {
        if (is_int($id)) {
            return $id >= 0 ? $id : null;
        }

        if (!is_string($id)) {
            return null;
        }

        $id = trim($id);

        if ($id === '' || strlen($id) > 64) {
            return null;
        }

        // Only a canonical non-negative integer becomes an int; "-5", "000123" and UUIDs stay strings.
        return self::integer($id, false) ?? $id;
    }

    /**
     * A key from outside that can be a key of this model, or null. With an integer key: an int, or the canonical form
     * of a non-negative integer within PHP_INT_MAX, so a stray string never reaches an integer column (PostgreSQL
     * would fail the query). With a string key: the key as a string, never cast ("000123" and "42" stay what they
     * are, PostgreSQL would fail an int against a varchar / uuid column too).
     *
     * @param class-string<Model>|Model $model
     */
    public static function forModel(Model|string $model, mixed $id): int|string|null
    {
        $model = is_string($model) ? new $model : $model;

        if (is_string($id)) {
            $id = trim($id);
        }

        if (self::hasIntegerKey($model)) {
            $id = self::integer($id, false);

            return $id !== null && $id >= 0 ? $id : null;
        }

        if (is_int($id)) {
            return (string) $id;
        }

        return is_string($id) && $id !== '' && strlen($id) <= 64 ? $id : null;
    }

    public static function hasIntegerKey(Model $model): bool
    {
        return in_array($model->getKeyType(), ['int', 'integer'], true);
    }

    /**
     * An int, or the canonical form of an integer that fits one; null otherwise.
     */
    private static function integer(mixed $id, bool $negative): ?int
    {
        if (is_int($id)) {
            return $id;
        }

        if (!is_string($id) || preg_match($negative ? '/^(0|-?[1-9]\d*)$/' : '/^(0|[1-9]\d*)$/', $id) !== 1) {
            return null;
        }

        $int = filter_var($id, FILTER_VALIDATE_INT);

        return $int === false ? null : $int;
    }
}
