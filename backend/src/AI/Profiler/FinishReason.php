<?php

declare(strict_types=1);

namespace App\AI\Profiler;

enum FinishReason: string
{
    case Stop = 'stop';
    case Length = 'length';
    case ToolCalls = 'tool_calls';
    case ContentFilter = 'content_filter';
    case Unknown = 'unknown';

    public static function fromValue(?string $value): self
    {
        return match ($value) {
            'stop' => self::Stop,
            'length' => self::Length,
            'tool_calls' => self::ToolCalls,
            'content_filter' => self::ContentFilter,
            default => self::Unknown,
        };
    }
}
