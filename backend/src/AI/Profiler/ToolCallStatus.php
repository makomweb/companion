<?php

declare(strict_types=1);

namespace App\AI\Profiler;

enum ToolCallStatus: string
{
    case Pending = 'pending';
    case Success = 'success';
    case Failed = 'failed';
}
