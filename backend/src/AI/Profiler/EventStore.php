<?php

declare(strict_types=1);

namespace App\AI\Profiler;

use NeuronAI\Observability\ObservabilityEvent;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * @phpstan-type EventType array{
 *  name: string,
 *  class: string,
 *  timestamp: float,
 *  data: array<string, mixed>
 * }
 */
final class EventStore
{
    /** @var EventType[] */
    private array $events = [];

    public function __construct(private NormalizerInterface $normalizer)
    {
    }

    public function add(object $event): void
    {
        assert($event instanceof ObservabilityEvent);

        /** @var array<string, mixed> $data */
        $data = $this->normalizer->normalize($event);

        $this->addData([
            'name' => $event->name(),
            'class' => $event::class,
            'timestamp' => microtime(true),
            'data' => $data,
        ]);
    }

    /** @param EventType $event */
    private function addData(array $event): void
    {
        $this->events[] = $event;
    }

    /** @return EventType[] */
    public function all(): array
    {
        return $this->events;
    }

    public function reset(): void
    {
        $this->events = [];
    }
}
