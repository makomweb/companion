<?php

declare(strict_types=1);

namespace App\AI\Profiler;

final readonly class PendingToolCall extends ToolCallSummary
{
    /**
     * @param array<string, mixed> $inputs
     */
    private function __construct(
        string $callId,
        string $name,
        string $description,
        array $inputs,
        public float $startedAt,
    ) {
        parent::__construct(
            callId: $callId,
            name: $name,
            description: $description,
            inputs: $inputs,
            result: ToolResult::empty(),
            status: ToolCallStatus::Pending,
        );
    }

    /**
     * @param array<string, mixed> $tool
     */
    public static function calling(array $tool, float $timestamp): self
    {
        $callId = $tool['callId'] ?? null;
        $name = $tool['name'] ?? null;
        $inputs = $tool['inputs'] ?? [];
        $description = $tool['description'] ?? null;

        assert(is_string($callId));
        assert(is_string($name));
        assert(is_array($inputs));

        // TODO: Replace with array_map()!
        $normalizedInputs = [];
        foreach ($inputs as $key => $value) {
            assert(is_string($key));
            $normalizedInputs[$key] = $value;
        }

        return new self(
            callId: $callId,
            name: $name,
            description: is_string($description) ? $description : '',
            inputs: $normalizedInputs,
            startedAt: $timestamp,
        );
    }
}
