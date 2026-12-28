<?php

declare(strict_types=1);

namespace App\AI\Rag;

use App\AI\Config;
use NeuronAI\RAG\Embeddings\OllamaEmbeddingsProvider;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class OllamaEmbeddingsProviderFactory
{
    public function __construct(
        private Config $config,
        #[Autowire(param: 'rag.embedding_model')]
        private string $model,
    ) {
    }

    public function create(): OllamaEmbeddingsProvider
    {
        return new OllamaEmbeddingsProvider(
            model: $this->model,
            url: $this->config->apiEndpoint,
        );
    }
}
