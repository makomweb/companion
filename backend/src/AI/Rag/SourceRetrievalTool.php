<?php

declare(strict_types=1);

namespace App\AI\Rag;

use NeuronAI\Tools\Toolkits\RetrievalTool;

final class SourceRetrievalTool extends RetrievalTool
{
    protected string $name = 'search_sources';

    protected ?string $description = 'Search the indexed Cloud Solutions Architect Markdown sources. '
        .'Use this tool for AWS architecture, certification, service, exam, lab and design questions. '
        .'Include the returned sourceName when citing information.';
}
