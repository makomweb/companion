<?php

declare(strict_types=1);

namespace App\AI;

use NeuronAI\Tools\ToolInterface;
use NeuronAI\Tools\Toolkits\AbstractToolkit;

final class AppToolkit extends AbstractToolkit
{
    /**
     * @param ToolInterface[] $tools
     */
    public function __construct(private readonly array $tools)
    {
    }

    public function provide(): array
    {
        return $this->tools;
    }

    public function guidelines(): ?string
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
