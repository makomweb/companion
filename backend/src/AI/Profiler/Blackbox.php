<?php

declare(strict_types=1);

namespace App\AI\Profiler;

use NeuronAI\Agent\AgentInterface;
use NeuronAI\Observability\ObservabilityEvent;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/** Collect events from the Neuron AI framework. */
final class Blackbox
{
    /** @param Event[] $events */
    public function __construct(
        private NormalizerInterface $normalizer,
        public array $events = [],
    ) {
    }

    /** @param iterable<AgentInterface> $agents */
    public function connect(iterable $agents): void
    {
        foreach ($agents as $agent) {
            assert($agent instanceof AgentInterface);
            $agent->subscribe(ObservabilityEvent::class, $this->add(...));
        }
    }

    public function add(object $event): void
    {
        assert($event instanceof ObservabilityEvent);

        /** @var array<string, mixed> $data */
        $data = $this->normalizer->normalize($event);

        $this->events[] = new Event(
            name: $event->name(),
            class: $event::class,
            timestamp: microtime(true),
            data: $data,
        );
    }

    public function reset(): void
    {
        $this->events = [];
    }
}
