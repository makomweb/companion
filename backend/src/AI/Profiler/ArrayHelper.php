<?php

declare(strict_types=1);

namespace App\AI\Profiler;

trait ArrayHelper
{
    /**
     * @return array<string, mixed>
     */
    protected static function arrayValue(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $normalized = [];
        foreach ($value as $key => $item) {
            if (is_string($key)) {
                $normalized[$key] = $item;
            }
        }

        return $normalized;
    }

    /**
     * @param array<string, array<string, mixed>> $array
     *
     * @return array<string, mixed>
     */
    protected static function arrayFrom(array $array, string $key): array
    {
        $value = $array[$key] ?? [];

        assert(is_array($value));

        return $value;
    }

    /**
     * @param array<string, mixed> $array
     */
    protected static function stringFrom(array $array, string $key): ?string
    {
        $value = $array[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * @param array<string, mixed> $array
     */
    protected static function intFrom(array $array, string $key): ?int
    {
        $value = $array[$key] ?? null;

        return is_int($value) ? $value : null;
    }
}
