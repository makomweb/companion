<?php

declare(strict_types=1);

namespace App\AI;

/**
 * Request-scoped registry for approval requests.
 * First request (stream) stores the pending chat/thread info.
 * Second request (approval) retrieves it and continues the stream.
 */
final class ApprovalRegistry
{
    /**
     * @var array<string, array{chat: object, thread_id: string|null, message: string}>
     */
    private static array $pendingRequests = [];

    /**
     * @var array<string, array<string, 'approve'|'reject'>>
     */
    private static array $decisions = [];

    /**
     * @param object $chat The NotesRag instance
     */
    public static function setPending(string $key, object $chat, ?string $threadId, string $message): void
    {
        self::$pendingRequests[$key] = [
            'chat' => $chat,
            'thread_id' => $threadId,
            'message' => $message,
        ];
    }

    public static function hasPending(string $key): bool
    {
        return isset(self::$pendingRequests[$key]);
    }

    /**
     * @return array{chat: object, thread_id: string|null, message: string}|null
     */
    public static function getPending(string $key): ?array
    {
        return self::$pendingRequests[$key] ?? null;
    }

    public static function removePending(string $key): void
    {
        unset(self::$pendingRequests[$key]);
    }

    /**
     * @param array<string, 'approve'|'reject'> $decisions
     */
    public static function setDecisions(string $key, array $decisions): void
    {
        self::$decisions[$key] = $decisions;
    }

    public static function hasDecisions(string $key): bool
    {
        return isset(self::$decisions[$key]);
    }

    /**
     * @return array<string, 'approve'|'reject'>
     */
    public static function getDecisions(string $key): array
    {
        return self::$decisions[$key] ?? [];
    }

    public static function removeDecisions(string $key): void
    {
        unset(self::$decisions[$key]);
    }

    public static function clear(): void
    {
        self::$pendingRequests = [];
        self::$decisions = [];
    }
}
