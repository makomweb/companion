<?php

declare(strict_types=1);

namespace App\AI\Profiler;

final readonly class InferenceCall
{
    public function __construct(
        public string $input,
        public string $output,
        public FinishReason $finishReason,
        public TokenUsage $usage,
        public float $startedAt,
        public float $stoppedAt,
    ) {
    }
}
