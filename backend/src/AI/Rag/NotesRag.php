<?php

declare(strict_types=1);

namespace App\AI\Rag;

use App\AI\Config;
use App\AI\NeuronAdapterInterface;
use App\AI\Profiler\Blackbox;
use NeuronAI\Chat\History\MessageStoreInterface;
use NeuronAI\Providers\AIProviderInterface;
use NeuronAI\Providers\Ollama\Ollama;
use NeuronAI\RAG\Embeddings\EmbeddingsProviderInterface;
use NeuronAI\RAG\Embeddings\OllamaEmbeddingsProvider;
use NeuronAI\RAG\Nodes\PostProcessNode;
use NeuronAI\RAG\Nodes\PreProcessNode;
use NeuronAI\RAG\Nodes\RetrievalNode;
use NeuronAI\RAG\RAG;
use NeuronAI\RAG\VectorStore\FileVectorStore;
use NeuronAI\RAG\VectorStore\VectorStoreInterface;
use NeuronAI\Tools\ToolInterface;
use NeuronAI\Tools\Toolkits\ToolkitInterface;
use NeuronAI\Workflow\Node;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.neuron_agent')]
final class NotesRag extends RAG
{
    private readonly MessageStoreInterface $chatMessageStore;

    public function __construct(
        private readonly NeuronAdapterInterface $adapter,
        private readonly OllamaEmbeddingsProvider $embeddings,
        private readonly FileVectorStore $vectorStore,
        MessageStoreInterface $messageStore,
        private readonly string $sourceDirectory,
        private readonly Config $config,
        Blackbox $blackbox,
    ) {
        parent::__construct();
        $this->chatMessageStore = $messageStore;
        $blackbox->connect([$this]);
    }

    #[\Override]
    protected function provider(): AIProviderInterface
    {
        return new Ollama(
            url: $this->config->apiEndpoint,
            model: $this->config->model,
        );
    }

    #[\Override]
    protected function messageStore(): MessageStoreInterface
    {
        return $this->chatMessageStore;
    }

    #[\Override]
    protected function vectorStore(): VectorStoreInterface
    {
        return $this->vectorStore;
    }

    #[\Override]
    protected function embeddings(): EmbeddingsProviderInterface
    {
        return $this->embeddings;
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
