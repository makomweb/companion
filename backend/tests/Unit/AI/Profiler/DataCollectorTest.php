<?php

declare(strict_types=1);

namespace App\Tests\Unit\AI\Observable;

use App\AI\Profiler\AgentRunStatus;
use App\AI\Profiler\AgentRunSummary;
use App\AI\Profiler\CompletedToolCall;
use App\AI\Profiler\DataCollector;
use App\AI\Profiler\EventStore;
use App\AI\Profiler\ToolCallStatus;
use NeuronAI\Observability\ObservabilityEvent;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\VarDumper\Cloner\Data;

final class DataCollectorTest extends TestCase
{
    #[Test]
    public function collects_late_events(): void
    {
        $eventStore = new EventStore(new ObjectNormalizer());
        $collector = new DataCollector($eventStore);
        $collector->collect(new Request(), new Response());

        $eventStore->add(new class extends ObservabilityEvent {});
        $collector->lateCollect();
        $profileCollector = clone $collector;
        $profileCollector->lateCollect();

        self::assertCount(1, $profileCollector->getEvents());
    }

    #[Test]
    public function reset_clears_events(): void
    {
        $eventStore = new EventStore(new ObjectNormalizer());
        $collector = new DataCollector($eventStore);
        $eventStore->add(new class extends ObservabilityEvent {});
        $collector->lateCollect();

        $collector->reset();

        self::assertSame([], $collector->getEvents());
    }

    #[Test]
    public function converts_event_data_to_var_dumper_data(): void
    {
        $eventStore = new EventStore(new ObjectNormalizer());
        $collector = new DataCollector($eventStore);

        self::assertInstanceOf(Data::class, $collector->varDump([
            'execution' => ['runId' => 'run-1'],
        ]));
    }

    #[Test]
    public function builds_agent_run_summary_from_event_stream(): void
    {
        $events = [
            [
                'name' => 'workflow-start',
                'class' => 'NeuronAI\Workflow\Observability\WorkflowStart',
                'timestamp' => 100.0,
                'data' => [],
            ],
            [
                'name' => 'inference-start',
                'class' => 'NeuronAI\Agent\Observability\InferenceStart',
                'timestamp' => 100.1,
                'data' => [
                    'execution' => ['workflowId' => 'workflow-1', 'runId' => 'run-1', 'executionAttempt' => 1],
                    'message' => [
                        'role' => 'user',
                        'content' => [['type' => 'text', 'content' => 'Welches Datum ist morgen?']],
                    ],
                ],
            ],
            [
                'name' => 'inference-stop',
                'class' => 'NeuronAI\Agent\Observability\InferenceStop',
                'timestamp' => 100.5,
                'data' => [
                    'execution' => ['workflowId' => 'workflow-1', 'runId' => 'run-1', 'executionAttempt' => 1],
                    'message' => ['role' => 'user', 'content' => 'Welches Datum ist morgen?'],
                    'response' => [
                        'message' => [
                            'role' => 'assistant',
                            'content' => [
                                ['type' => 'reasoning', 'content' => 'I should resolve tomorrow.'],
                            ],
                            'usage' => [
                                'input_tokens' => 662,
                                'output_tokens' => 72,
                                'cached_input_tokens' => 0,
                                'reasoning_tokens' => 0,
                            ],
                            '__meta' => ['stop_reason' => 'stop'],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'tool-calling',
                'class' => 'NeuronAI\Agent\Observability\ToolCalling',
                'timestamp' => 100.6,
                'data' => [
                    'tool' => [
                        'callId' => 'resolve-date-1',
                        'name' => 'resolve_date',
                        'description' => 'Resolve a date expression.',
                        'inputs' => ['input' => 'tomorrow'],
                    ],
                ],
            ],
            [
                'name' => 'tool-called',
                'class' => 'NeuronAI\Agent\Observability\ToolCalled',
                'timestamp' => 100.7,
                'data' => [
                    'tool' => [
                        'callId' => 'resolve-date-1',
                        'name' => 'resolve_date',
                        'description' => 'Resolve a date expression.',
                        'inputs' => ['input' => 'tomorrow'],
                        'result' => [['type' => 'text', 'content' => '2026-11-30']],
                    ],
                ],
            ],
            [
                'name' => 'inference-start',
                'class' => 'NeuronAI\Agent\Observability\InferenceStart',
                'timestamp' => 100.8,
                'data' => [
                    'execution' => ['workflowId' => 'workflow-1', 'runId' => 'run-1', 'executionAttempt' => 1],
                ],
            ],
            [
                'name' => 'inference-stop',
                'class' => 'NeuronAI\Agent\Observability\InferenceStop',
                'timestamp' => 101.2,
                'data' => [
                    'response' => [
                        'message' => [
                            'role' => 'assistant',
                            'content' => [
                                ['type' => 'text', 'content' => 'Morgen ist der 30. November 2026.'],
                            ],
                            'usage' => [
                                'input_tokens' => 100,
                                'output_tokens' => 20,
                            ],
                            '__meta' => ['stop_reason' => 'stop'],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'workflow-end',
                'class' => 'NeuronAI\Workflow\Observability\WorkflowEnd',
                'timestamp' => 101.3,
                'data' => [
                    'workflowId' => 'workflow-1',
                    'runId' => 'run-1',
                    'executionAttempt' => 1,
                    'status' => 'completed',
                    'state' => [],
                ],
            ],
        ];

        $summary = AgentRunSummary::fromEvents($events);

        self::assertSame('workflow-1', $summary->workflowId);
        self::assertSame('run-1', $summary->runId);
        self::assertSame(1, $summary->executionAttempt);
        self::assertSame(AgentRunStatus::Completed, $summary->status);
        self::assertSame('Welches Datum ist morgen?', $summary->input);
        self::assertSame('Morgen ist der 30. November 2026.', $summary->output);
        self::assertSame(['I should resolve tomorrow.'], $summary->reasoning);
        self::assertCount(2, $summary->inferenceCalls);
        self::assertCount(1, $summary->toolCalls);
        self::assertSame('resolve_date', $summary->toolCalls[0]->name);
        self::assertInstanceOf(CompletedToolCall::class, $summary->toolCalls[0]);
        self::assertSame(ToolCallStatus::Success, $summary->toolCalls[0]->status);
        self::assertSame(762, $summary->metrics->promptTokens);
        self::assertSame(92, $summary->metrics->completionTokens);
        self::assertEqualsWithDelta(1300.0, $summary->metrics->durationMs, 0.001);
    }

    #[Test]
    public function derives_completed_status_from_agent_end_node(): void
    {
        $events = [
            [
                'name' => 'workflow-node-start',
                'class' => 'NeuronAI\Workflow\Observability\WorkflowNodeStart',
                'timestamp' => 100.0,
                'data' => [
                    'node' => 'NeuronAI\Agent\Nodes\AgentStartNode',
                    'execution' => ['workflowId' => 'workflow-1', 'runId' => 'run-1', 'executionAttempt' => 1],
                ],
            ],
            [
                'name' => 'inference-start',
                'class' => 'NeuronAI\Agent\Observability\InferenceStart',
                'timestamp' => 100.1,
                'data' => [
                    'execution' => ['workflowId' => 'workflow-1', 'runId' => 'run-1', 'executionAttempt' => 1],
                    'message' => [
                        'role' => 'user',
                        'content' => [['type' => 'text', 'content' => 'Hallo']],
                    ],
                ],
            ],
            [
                'name' => 'inference-stop',
                'class' => 'NeuronAI\Agent\Observability\InferenceStop',
                'timestamp' => 100.5,
                'data' => [
                    'message' => ['role' => 'user', 'content' => 'Hallo'],
                    'response' => [
                        'message' => [
                            'role' => 'assistant',
                            'content' => [['type' => 'text', 'content' => 'Hallo!']],
                            'usage' => [],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'workflow-node-end',
                'class' => 'NeuronAI\Workflow\Observability\WorkflowNodeEnd',
                'timestamp' => 100.6,
                'data' => [
                    'node' => 'NeuronAI\Agent\Nodes\AgentEndNode',
                    'outcome' => 'completed',
                    'execution' => ['workflowId' => 'workflow-1', 'runId' => 'run-1', 'executionAttempt' => 1],
                ],
            ],
        ];

        $summary = AgentRunSummary::fromEvents($events);

        self::assertSame(AgentRunStatus::Completed, $summary->status);
        self::assertSame('Hallo', $summary->input);
        self::assertSame('Hallo!', $summary->output);
    }
}
