<?php

declare(strict_types=1);

namespace App\AI\Profiler;

use NeuronAI\Agent\AgentInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Subscribes the black box to all Neuron agents (Chat, RAG, etc.).
 *
 * This listener runs early on KernelEvents::REQUEST and subscribes the event store
 * to capture all Neuron-AI ObservabilityEvents during request handling.
 *
 * The black box can be used in the Symfony Web Profiler data collector.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 1000)]
final readonly class EventSubscriber
{
    /**
     * @param iterable<AgentInterface> $agents
     */
    public function __construct(
        #[AutowireIterator('app.neuron_agent')]
        private iterable $agents,
        private Blackbox $blackbox,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if ($event->isMainRequest()) {
            $this->blackbox->connect($this->agents);
        }
    }
}
