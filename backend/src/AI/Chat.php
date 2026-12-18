<?php

declare(strict_types=1);

namespace App\AI;

use NeuronAI\Agent\Agent;
use NeuronAI\Chat\History\MessageStoreInterface;
use NeuronAI\Providers\AIProviderInterface;
use NeuronAI\Tools\ToolInterface;
use NeuronAI\Tools\Toolkits\ToolkitInterface;
use NeuronAI\Workflow\Persistence\PersistenceInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.neuron_agent')]
final class Chat extends Agent
{
    public function __construct(private readonly NeuronAdapterInterface $adapter)
    {
        parent::__construct();
    }

    #[\Override]
    protected function nodes(): array
    {
        $this->parallelToolCalls(false);

        return parent::nodes();
    }

    #[\Override]
    protected function persistence(): PersistenceInterface
    {
        return $this->adapter->getPersistence();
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
    protected function instructions(): string
    {
        return 'You are a helpful and concise AI assistant. '
            .'Provide answers in a maximum of 4 sentences. '
            .'Be friendly and direct. '
            .'For AWS, Cloud Solutions Architect, exam, lab and architecture questions, use the search_sources tool before answering. '
            .'Use the returned sourceName values as source references and clearly say if the indexed sources do not contain enough information. '
            .'Format your response as plain, easy-to-understand flowing text.';
    }

    /**
     * @return ToolInterface[]|ToolkitInterface[]
     */
    #[\Override]
    protected function tools(): array
    {
        return $this->adapter->getTools();
    }
}
