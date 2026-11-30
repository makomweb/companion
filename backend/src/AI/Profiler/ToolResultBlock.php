<?php

declare(strict_types=1);

namespace App\AI\Profiler;

final readonly class ToolResultBlock
{
    public function __construct(
        public string $type,
        public string $content,
    ) {
    }
}
