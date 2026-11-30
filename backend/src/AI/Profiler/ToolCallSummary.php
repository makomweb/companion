<?php

declare(strict_types=1);

namespace App\AI\Profiler;

abstract readonly class ToolCallSummary
{
    /**
     * @param array<string, mixed> $inputs
     */
    protected function __construct(
        public string $callId,
        public string $name,
        public string $description,
        public array $inputs,
        public ToolResult $result,
        public ToolCallStatus $status,
    ) {
    }
}
