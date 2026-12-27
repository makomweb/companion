<?php

declare(strict_types=1);

namespace App\AI;

/**
 * Request-scoped registry for approval decisions.
 * Browser POSTs to ApprovalController which populates this via ApprovalRegistry::set().
 */
final class ApprovalRegistry
{
    /**
     * @var array<string, array<string, 'approve'|'reject'>>
     */
    private static array $decisions = [];

    /**
     * @param array<string, 'approve'|'reject'> $decisions
     */
    public static function set(string $key, array $decisions): void
    {
        self::$decisions[$key] = $decisions;
    }

    public static function has(string $key): bool
    {
        return isset(self::$decisions[$key]);
    }

    /**
     * @return array<string, 'approve'|'reject'>
     */
    public static function get(string $key): array
    {
        return self::$decisions[$key] ?? [];
    }

    public static function remove(string $key): void
    {
        unset(self::$decisions[$key]);
    }

    public static function clear(): void
    {
        self::$decisions = [];
    }
}
