<?php

declare(strict_types=1);

namespace App\AI\Profiler;

use App\AI\Chat;
use NeuronAI\Observability\ObservabilityEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Subscribes the DataCollector to the Chat agent's event dispatcher.
 *
 * This listener runs early on KernelEvents::REQUEST and subscribes the data
 * collector to capture all Neuron-AI ObservabilityEvents during request handling.
 *
 * The collector is then available in the Symfony Web Profiler panel.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 1000)]
final readonly class EventSubscriber
{
    public function __construct(
        private DataCollector $dataCollector,
        private Chat $chat,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if ($event->isMainRequest()) {
            $this->chat->subscribe(
                ObservabilityEvent::class,
                $this->dataCollector->collectEvent(...));
        }
    }
}
