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
        return 'You are a helpful and concise AWS Cloud Solutions Architect assistant. '
            .'Answer from the indexed Cloud Solutions Architect sources and the attached images. '
            .'Use source names as references and clearly say if the sources do not contain enough information. '
            .'Format the answer in plain, easy-to-understand flowing text.';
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
