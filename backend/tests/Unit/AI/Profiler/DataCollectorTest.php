<?php

declare(strict_types=1);

namespace App\Tests\Unit\AI\Observable;

use App\AI\Profiler\Blackbox;
use App\AI\Profiler\DataCollector;
use App\AI\Profiler\Event;
use App\AI\Profiler\Summary;
use NeuronAI\Agent\Nodes\AgentStartNode;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;

final class DataCollectorTest extends TestCase
{
    #[Test]
    public function summary_reads_request_from_plain_agent_start(): void
    {
        $blackbox = new Blackbox(new ObjectNormalizer(), [
            new Event('workflow-node-end', AgentStartNode::class, 100.0, [
                'node' => AgentStartNode::class,
                'state' => [
                    'request' => [
                        'messages' => [
                            ['role' => 'user', 'content' => [['type' => 'text', 'content' => 'Hello']]],
                        ],
                    ],
                ],
            ]),
        ]);

        self::assertSame('Hello', Summary::create($blackbox)->getInput());
    }

    #[Test]
    public function summary_duration_is_in_milliseconds(): void
    {
        $blackbox = new Blackbox(new ObjectNormalizer(), [
            new Event('workflow-start', 'start', 100.0, []),
            new Event('workflow-end', 'end', 100.25, []),
        ]);

        self::assertEqualsWithDelta(
            250.0,
            Summary::create($blackbox)->getDurationMs(),
            0.001,
        );
    }

    #[Test]
    public function summary_formats_associative_tool_inputs(): void
    {
        $blackbox = new Blackbox(new ObjectNormalizer(), [
            new Event('tool-calling', 'start', 100.0, [
                'tool' => [
                    'callId' => 'search-1',
                    'name' => 'search',
                    'description' => 'Search',
                    'inputs' => [
                        'query' => 'symfony profiler',
                        'limit' => 5,
                        'filters' => ['active' => true],
                    ],
                ],
            ]),
            new Event('tool-called', 'stop', 100.5, [
                'tool' => [
                    'callId' => 'search-1',
                    'result' => [
                        ['type' => 'text', 'content' => 'First result'],
                        ['type' => 'text', 'content' => 'Second result'],
                    ],
                ],
            ]),
        ]);

        $tool = Summary::create($blackbox)->getToolCalls()[0];

        self::assertSame(
            "query: symfony profiler\nlimit: 5\nfilters: {\"active\":true}",
            $tool->getInput(),
        );
        self::assertSame("First result\nSecond result", $tool->getOutput());
    }

    #[Test]
    public function collector_captures_events_emitted_during_streaming(): void
    {
        $blackbox = new Blackbox(new ObjectNormalizer(), [
            new Event('inference-start', 'start', 100.0, [
                'message' => ['role' => 'user', 'content' => 'Hello'],
            ]),
        ]);
        $collector = new DataCollector($blackbox);
        $collector->collect(new Request(), new Response());
        $profileCollector = clone $collector;

        $blackbox->events[] = new Event('inference-stop', 'stop', 101.0, [
            'provider' => 'provider',
            'model' => 'model',
            'response' => ['message' => ['role' => 'assistant', 'content' => 'Hi']],
        ]);
        $profileCollector->lateCollect();

        $inferences = $profileCollector->getSummary()->getInferenceCalls();

        self::assertCount(1, $inferences);
        self::assertSame('Hi', $inferences[0]->getOutput());
        self::assertEqualsWithDelta(1000.0, $inferences[0]->getDurationMs(), 0.001);
    }

    #[Test]
    public function collector_survives_cloning(): void
    {
        $blackbox = new Blackbox(new ObjectNormalizer());
        $collector = new DataCollector($blackbox);

        $profileCollector = clone $collector;

        self::assertSame([], $profileCollector->getEvents());
    }

    #[Test]
    public function collector_resets_blackbox_events(): void
    {
        $blackbox = new Blackbox(new ObjectNormalizer(), [
            new Event('inference-start', 'start', 100.0, []),
        ]);
        $collector = new DataCollector($blackbox);
        $collector->lateCollect();

        $collector->reset();

        self::assertSame([], $collector->getEvents());
        self::assertSame([], $blackbox->events);
    }

    #[Test]
    public function tool_output_accepts_a_plain_string(): void
    {
        $blackbox = new Blackbox(new ObjectNormalizer(), [
            new Event('tool-calling', 'start', 100.0, [
                'tool' => [
                    'callId' => 'search-1',
                    'name' => 'search_sources',
                    'description' => 'Search',
                    'inputs' => ['query' => 'VPC'],
                ],
            ]),
            new Event('tool-called', 'stop', 100.5, [
                'tool' => [
                    'callId' => 'search-1',
                    'result' => 'AWS VPC result',
                ],
            ]),
        ]);

        $tool = Summary::create($blackbox)->getToolCalls()[0];

        self::assertSame('AWS VPC result', $tool->getOutput());
    }

    #[Test]
    public function tool_output_accepts_a_nested_text_block_list(): void
    {
        $result = [[[
            'type' => 'text',
            'content' => 'Converting "vorgestern" has failed.',
            'meta' => [],
        ]]];
        $blackbox = new Blackbox(new ObjectNormalizer(), [
            new Event('tool-calling', 'start', 100.0, [
                'tool' => [
                    'callId' => 'resolve-date-1',
                    'name' => 'resolve_date',
                    'description' => 'Resolve a natural-language date',
                    'inputs' => ['date' => 'vorgestern'],
                ],
            ]),
            new Event('tool-called', 'stop', 100.5, [
                'tool' => [
                    'callId' => 'resolve-date-1',
                    'result' => $result,
                ],
            ]),
        ]);

        $tool = Summary::create($blackbox)->getToolCalls()[0];

        self::assertSame('Converting "vorgestern" has failed.', $tool->getOutput());
    }

    #[Test]
    public function summary_reads_usage_from_final_workflow_node(): void
    {
        $blackbox = new Blackbox(new ObjectNormalizer(), [
            new Event('workflow-node-end', 'node', 100.0, [
                'state' => [
                    'message' => [
                        'usage' => [
                            'input_tokens' => 10,
                            'output_tokens' => 5,
                            'cached_input_tokens' => 2,
                            'reasoning_tokens' => 1,
                        ],
                    ],
                ],
            ]),
            new Event('workflow-node-end', 'node', 101.0, [
                'state' => [
                    'message' => [
                        'usage' => [
                            'input_tokens' => 20,
                            'output_tokens' => 8,
                            'cached_input_tokens' => 3,
                            'reasoning_tokens' => 2,
                        ],
                    ],
                ],
            ]),
        ]);

        self::assertSame([
            'input_tokens' => 20,
            'output_tokens' => 8,
            'cached_input_tokens' => 3,
            'reasoning_tokens' => 2,
        ], Summary::create($blackbox)->getUsage());
    }
}
