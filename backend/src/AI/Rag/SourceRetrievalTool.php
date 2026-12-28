<?php

declare(strict_types=1);

namespace App\AI\Rag;

use NeuronAI\RAG\Embeddings\OllamaEmbeddingsProvider;
use NeuronAI\RAG\Retrieval\SimilarityRetrieval;
use NeuronAI\RAG\VectorStore\FileVectorStore;
use NeuronAI\Tools\Toolkits\RetrievalTool;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.neuron_tool')]
final class SourceRetrievalTool extends RetrievalTool
{
    protected string $name = 'search_sources';

    protected ?string $description = 'Search the indexed Cloud Solutions Architect Markdown sources. '
        .'Use this tool for AWS architecture, certification, service, exam, lab and design questions. '
        .'Include the returned sourceName when citing information.';

    public function __construct(
        OllamaEmbeddingsProvider $embeddings,
        FileVectorStore $vectorStore,
    ) {
        parent::__construct(new SimilarityRetrieval(
            vectorStore: $vectorStore,
            embeddingProvider: $embeddings,
        ));
    }
}
