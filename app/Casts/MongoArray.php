<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Array cast that tolerates every shape an array attribute can have in MongoDB.
 *
 * Laravel's built-in "array" cast always runs the raw value through
 * json_decode(), so a natively stored BSON array makes it throw
 * "json_decode(): Argument #1 ($json) must be of type string, array given".
 *
 * This cast accepts all of:
 *   - a JSON string  (what Laravel's "array" cast writes)
 *   - a BSON array   (what raw inserts / legacy data wrote)
 *   - a native array
 *
 * Writes always use the JSON-string format, so the stored shape stays
 * consistent with existing rows.
 */
class MongoArray implements CastsAttributes
{
    /**
     * Read the attribute.
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null) {
            return [];
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : [];
        }

        if ($value instanceof \JsonSerializable) {
            $decoded = json_decode(json_encode($value), true);
            return is_array($decoded) ? $decoded : [];
        }

        if ($value instanceof \Traversable) {
            return iterator_to_array($value);
        }

        if (is_array($value)) {
            return $value;
        }

        return (array) $value;
    }

    /**
     * Store the attribute.
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null) {
            return [$key => null];
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : [$value];
        } elseif ($value instanceof \Traversable) {
            $value = iterator_to_array($value);
        } elseif (! is_array($value)) {
            $value = (array) $value;
        }

        return [$key => json_encode($value)];
    }
}
