<?php

declare(strict_types=1);

namespace App\AI\Profiler;

final readonly class CompletedToolCall extends ToolCallSummary
{
    /**
     * @param array<string, mixed> $inputs
     */
    private function __construct(
        string $callId,
        string $name,
        string $description,
        array $inputs,
        ToolResult $result,
        ToolCallStatus $status,
        public float $startedAt,
        public float $completedAt,
        public float $durationMs,
    ) {
        assert(ToolCallStatus::Pending !== $status);
        assert($completedAt >= $startedAt);

        parent::__construct(
            callId: $callId,
            name: $name,
            description: $description,
            inputs: $inputs,
            result: $result,
            status: $status,
        );
    }

    public static function fromPending(
        PendingToolCall $pending,
        ToolResult $result,
        float $timestamp,
        ToolCallStatus $status = ToolCallStatus::Success,
    ): self {
        assert($timestamp >= $pending->startedAt);

        return new self(
            callId: $pending->callId,
            name: $pending->name,
            description: $pending->description,
            inputs: $pending->inputs,
            result: $result,
            status: $status,
            startedAt: $pending->startedAt,
            completedAt: $timestamp,
            durationMs: ($timestamp - $pending->startedAt) * 1000,
        );
    }
}
