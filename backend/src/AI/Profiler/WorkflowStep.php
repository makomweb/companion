<?php

declare(strict_types=1);

namespace App\AI\Profiler;

final readonly class WorkflowStep
{
    public function __construct(
        public string $type,
        public string $node,
        public float $timestamp,
        public WorkflowStepStatus $status,
    ) {
    }
}
