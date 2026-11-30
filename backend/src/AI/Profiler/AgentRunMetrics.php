<?php

declare(strict_types=1);

namespace App\AI\Profiler;

final readonly class AgentRunMetrics
{
    private function __construct(
        public int $inferenceCallCount,
        public int $toolCallCount,
        public int $promptTokens,
        public int $completionTokens,
        public int $cachedInputTokens,
        public int $reasoningTokens,
        public float $durationMs = 0.0,
    ) {
    }

    /**
     * @param InferenceCall[]                                                                    $inferenceCalls
     * @param ToolCallSummary[]                                                                  $toolCalls
     * @param array{name: string, class: string, timestamp: float, data: array<string, mixed>}[] $events
     */
    public static function fromCalls(
        array $inferenceCalls,
        array $toolCalls,
        array $events,
    ): self {
        $totals = array_reduce(
            $inferenceCalls,
            static function (array $totals, InferenceCall $call): array {
                return [
                    'promptTokens' => $totals['promptTokens'] + $call->usage->promptTokens,
                    'completionTokens' => $totals['completionTokens'] + $call->usage->completionTokens,
                    'cachedInputTokens' => $totals['cachedInputTokens'] + $call->usage->cachedInputTokens,
                    'reasoningTokens' => $totals['reasoningTokens'] + $call->usage->reasoningTokens,
                ];
            },
            [
                'promptTokens' => 0,
                'completionTokens' => 0,
                'cachedInputTokens' => 0,
                'reasoningTokens' => 0,
            ],
        );
        /** @var array{promptTokens: int, completionTokens: int, cachedInputTokens: int, reasoningTokens: int} $totals */
        $durationMs = [] !== $events
            ? ($events[array_key_last($events)]['timestamp'] - $events[0]['timestamp']) * 1000
            : 0.0;

        return new self(
            inferenceCallCount: count($inferenceCalls),
            toolCallCount: count($toolCalls),
            promptTokens: $totals['promptTokens'],
            completionTokens: $totals['completionTokens'],
            cachedInputTokens: $totals['cachedInputTokens'],
            reasoningTokens: $totals['reasoningTokens'],
            durationMs: $durationMs,
        );
    }
}
