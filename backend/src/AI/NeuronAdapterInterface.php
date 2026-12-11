<?php

declare(strict_types=1);

namespace App\AI;

use NeuronAI\Chat\History\MessageStoreInterface;
use NeuronAI\Providers\AIProviderInterface;
use NeuronAI\RAG\Embeddings\EmbeddingsProviderInterface;
use NeuronAI\RAG\VectorStore\VectorStoreInterface;
use NeuronAI\Tools\ToolInterface;
use NeuronAI\Tools\Toolkits\ToolkitInterface;

interface NeuronAdapterInterface
{
    public function createAIProvider(): AIProviderInterface;

    public function getMessageStore(): MessageStoreInterface;

    public function getEmbeddingsProvider(): EmbeddingsProviderInterface;

    public function getVectorStore(): VectorStoreInterface;

    /**
     * @return ToolInterface[]|ToolkitInterface[]
     */
    public function getTools(): array;
}
