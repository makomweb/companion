<?php

declare(strict_types=1);

namespace App\AI\Profiler;

use NeuronAI\Observability\ObservabilityEvent;
use Symfony\Bundle\FrameworkBundle\DataCollector\AbstractDataCollector;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\DataCollector\LateDataCollectorInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\VarDumper\Cloner\Data;

/**
 * Data collector for Neuron-AI observability events.
 *
 * Captures all ObservabilityEvents emitted during request handling and
 * displays them in the Symfony Web Profiler with timeline, statistics,
 * and execution flow visualization.
 *
 * To use, subscribe this collector to the Neuron-AI event dispatcher:
 *
 *     $workflow->subscribe(ObservabilityEvent::class, $collector);
 *
 * Or register as a PSR-14 listener in your Symfony services configuration.
 */
#[AutoconfigureTag('data_collector', [
    'id' => 'app.neuron_ai',
    'template' => 'profiler/neuron_ai.html.twig',
])]
class DataCollector extends AbstractDataCollector implements LateDataCollectorInterface
{
    /** @var \ArrayObject<int, array{name: string, class: string, timestamp: float, data: array<string, mixed>}> */
    private readonly \ArrayObject $events;

    public function __construct(private NormalizerInterface $normalizer)
    {
        $this->events = new \ArrayObject();
    }

    public function collect(Request $request, Response $response, ?\Throwable $exception = null): void
    {
        // NOTE: We collect manually via collectEvent()
    }

    public function lateCollect(): void
    {
        $this->data = $this->events->getArrayCopy();
    }

    public function collectEvent(object $event): void
    {
        assert($event instanceof ObservabilityEvent);
        $data = $this->normalizer->normalize($event);
        assert(is_array($data));
        /** @var array<string, mixed> $data */
        $this->events[] = [
            'name' => $event->name(),
            'class' => $event::class,
            'timestamp' => microtime(true),
            'data' => $data,
        ];
    }

    /** @return array{name: string, class: string, timestamp: float, data: array<string, mixed>}[] */
    public function getEvents(): array
    {
        /** @var array<int, array{name: string, class: string, timestamp: float, data: array<string, mixed>}> $events */
        $events = $this->data;

        return $events;
    }

    public function getSummary(): ?AgentRunSummary
    {
        $events = $this->getEvents();

        return !empty($events)
            ? AgentRunSummary::fromEvents($events)
            : null;
    }

    public function getName(): string
    {
        return 'app.neuron_ai';
    }

    public function varDump(mixed $value): Data
    {
        return $this->cloneVar($value);
    }

    public function reset(): void
    {
        $this->events->exchangeArray([]);
        $this->data = [];
    }
}
