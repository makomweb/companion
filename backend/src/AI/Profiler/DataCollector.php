<?php

declare(strict_types=1);

namespace App\AI\Profiler;

use Symfony\Bundle\FrameworkBundle\DataCollector\AbstractDataCollector;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\DataCollector\LateDataCollectorInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\VarDumper\Cloner\Data;

#[AutoconfigureTag('data_collector', [
    'id' => 'app.neuron_ai.v2',
    'template' => 'profiler/neuron_ai.html.twig',
])]
class DataCollector extends AbstractDataCollector implements LateDataCollectorInterface
{
    public function __construct(private Blackbox $blackbox)
    {
        $this->data = [];
    }

    public function __serialize(): array
    {
        return [
            'events' => $this->getEvents(),
        ];
    }

    /**
     * @param array{events?: Event[]} $data
     */
    public function __unserialize(array $data): void
    {
        /** @var Event[] $events */
        $events = $data['events'] ?? [];
        $this->blackbox = new Blackbox(
            normalizer: new Serializer([new ObjectNormalizer()]),
            events: $events,
        );
        $this->data = [];
    }

    public function collect(Request $request, Response $response, ?\Throwable $exception = null): void
    {
        // NOTE: We already collected all events in the EventStore $events
    }

    public function lateCollect(): void
    {
        $this->data = [
            'events' => $this->blackbox->events,
        ];
    }

    /** @return Event[] */
    public function getEvents(): array
    {
        $events = $this->data['events'] ?? $this->blackbox->events;
        assert(is_array($events));

        /** @var Event[] $events */
        return $events;
    }

    public function getSummary(): Summary
    {
        return Summary::create($this->blackbox);
    }

    public function getName(): string
    {
        return 'app.neuron_ai.v2';
    }

    public function reset(): void
    {
        $this->blackbox->reset();
        parent::reset();
    }

    public function varDump(mixed $value): Data
    {
        return $this->cloneVar($value);
    }
}
