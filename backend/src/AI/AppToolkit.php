<?php

declare(strict_types=1);

namespace App\AI;

use App\AI\Rag\SourceRetrievalTool;
use App\AI\Tool\CurrentTime;
use App\AI\Tool\ResolveDate;
use NeuronAI\Tools\Toolkits\AbstractToolkit;

final class AppToolkit extends AbstractToolkit
{
    public function __construct(
        private readonly CurrentTime $currentTime,
        private readonly SourceRetrievalTool $searchSources,
        private readonly ResolveDate $resolveDate,
    ) {
    }

    public function provide(): array
    {
        return [
            $this->currentTime,
            $this->searchSources,
            $this->resolveDate,
        ];
    }

    public function guidelines(): string
    {
        return <<<'TEXT'
You have access to the following tools to assist with queries:

- **current_time**: Read the current server date and time in ISO 8601 format
- **search_sources**: Search the indexed sources for relevant information
- **resolve_date**: Resolve date and time-related calculations

Use these tools strategically to provide accurate and up-to-date information.
TEXT;
    }
}
