<?php

declare(strict_types=1);

namespace App\AI\Profiler;

final readonly class TokenUsage
{
    public function __construct(
        public int $promptTokens = 0,
        public int $completionTokens = 0,
        public int $cachedInputTokens = 0,
        public int $reasoningTokens = 0,
    ) {
    }

    public function totalTokens(): int
    {
        return $this->promptTokens + $this->completionTokens;
    }
}
