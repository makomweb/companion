<?php

declare(strict_types=1);

namespace App\AI\Profiler;

use App\AI\Chat;
use NeuronAI\Observability\ObservabilityEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Subscribes the event store to the Chat agent's event dispatcher.
 *
 * This listener runs early on KernelEvents::REQUEST and subscribes the event store
 * to capture all Neuron-AI ObservabilityEvents during request handling.
 *
 * The event store is then available in the Symfony Web Profiler data collector.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 1000)]
final readonly class EventSubscriber
{
    public function __construct(
        private Chat $chat,
        private EventStore $eventStore,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if ($event->isMainRequest()) {
            $this->chat->subscribe(
                ObservabilityEvent::class,
                $this->eventStore->add(...));
        }
    }
}
