<?php

declare(strict_types=1);

namespace App\AI\Profiler;

enum WorkflowStepStatus: string
{
    case Started = 'started';
    case Completed = 'completed';
}
