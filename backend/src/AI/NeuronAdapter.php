<?php

declare(strict_types=1);

namespace App\AI;

use NeuronAI\Chat\History\MessageStoreInterface;
use NeuronAI\Providers\AIProviderInterface;
use NeuronAI\Providers\Ollama\Ollama;
use NeuronAI\RAG\Embeddings\EmbeddingsProviderInterface;
use NeuronAI\RAG\Embeddings\OllamaEmbeddingsProvider;
use NeuronAI\RAG\VectorStore\FileVectorStore;
use NeuronAI\RAG\VectorStore\VectorStoreInterface;
use NeuronAI\Tools\ToolInterface;
use NeuronAI\Tools\Toolkits\ToolkitInterface;
use NeuronAI\Workflow\Persistence\FilePersistence;
use NeuronAI\Workflow\Persistence\PersistenceInterface;

final class NeuronAdapter implements NeuronAdapterInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly MessageStoreInterface $messageStore,
        private readonly OllamaEmbeddingsProvider $embeddings,
        private readonly FileVectorStore $vectorStore,
        private readonly FilePersistence $persistence,
        private readonly AppToolkit $toolkit,
    ) {
    }

    public function createAIProvider(): AIProviderInterface
    {
        return new Ollama(
            url: $this->config->apiEndpoint,
            model: $this->config->model,
        );
    }

    public function getMessageStore(): MessageStoreInterface
    {
        return $this->messageStore;
    }

    public function getEmbeddingsProvider(): EmbeddingsProviderInterface
    {
        return $this->embeddings;
    }

    public function getVectorStore(): VectorStoreInterface
    {
        return $this->vectorStore;
    }

    public function getPersistence(): PersistenceInterface
    {
        return $this->persistence;
    }

    /**
     * @return ToolInterface[]|ToolkitInterface[]
     */
    public function getTools(): array
    {
        return [$this->toolkit];
    }
}
