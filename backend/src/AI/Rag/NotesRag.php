<?php

declare(strict_types=1);

namespace App\AI\Rag;

use App\AI\NeuronAdapterInterface;
use App\AI\Profiler\Blackbox;
use NeuronAI\Chat\History\MessageStoreInterface;
use NeuronAI\Providers\AIProviderInterface;
use NeuronAI\RAG\Embeddings\EmbeddingsProviderInterface;
use NeuronAI\RAG\Nodes\PostProcessNode;
use NeuronAI\RAG\Nodes\PreProcessNode;
use NeuronAI\RAG\Nodes\RetrievalNode;
use NeuronAI\RAG\RAG;
use NeuronAI\RAG\VectorStore\VectorStoreInterface;
use NeuronAI\Tools\ToolInterface;
use NeuronAI\Tools\Toolkits\ToolkitInterface;
use NeuronAI\Workflow\Node;
use NeuronAI\Workflow\Persistence\PersistenceInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.neuron_agent')]
final class NotesRag extends RAG
{
    public function __construct(
        private readonly NeuronAdapterInterface $adapter,
        private readonly string $sourceDirectory,
        Blackbox $blackbox,
    ) {
        parent::__construct();
        $blackbox->connect([$this]);
    }

    #[\Override]
    protected function provider(): AIProviderInterface
    {
        return $this->adapter->createAIProvider();
    }

    #[\Override]
    protected function persistence(): PersistenceInterface
    {
        return $this->adapter->getPersistence();
    }

    #[\Override]
    protected function messageStore(): MessageStoreInterface
    {
        return $this->adapter->getMessageStore();
    }

    #[\Override]
    protected function vectorStore(): VectorStoreInterface
    {
        return $this->adapter->getVectorStore();
    }

    #[\Override]
    protected function embeddings(): EmbeddingsProviderInterface
    {
        return $this->adapter->getEmbeddingsProvider();
    }

    #[\Override]
    protected function instructions(): string
    {
        return <<<'TEXT'
You have access to the following tools to assist with queries:

- **current_time**: Read the current server date and time in ISO 8601 format
- **search_sources**: Search the indexed sources for relevant information
- **resolve_date**: Resolve date and time-related calculations

Use these tools strategically to provide accurate and up-to-date information.
TEXT;
    }

    /** @return ToolInterface[]|ToolkitInterface[] */
    #[\Override]
    protected function tools(): array
    {
        return $this->adapter->getTools();
    }

    /** @return Node[] */
    #[\Override]
    protected function entryNodes(): array
    {
        return [
            new PreProcessNode([]),
            new RetrievalNode($this->resolveRetrieval(), $this->resolveRetrievalScope()),
            new PostProcessNode([]),
            new VisionInstructionsNode($this->sourceDirectory),
        ];
    }
}
