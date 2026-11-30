<?php

declare(strict_types=1);

namespace App\AI\Profiler;

final readonly class AgentRunSummary
{
    /**
     * @param InferenceCall[]   $inferenceCalls
     * @param ToolCallSummary[] $toolCalls
     * @param WorkflowStep[]    $workflowSteps
     * @param string[]          $reasoning
     */
    private function __construct(
        public string $workflowId,
        public string $runId,
        public int $executionAttempt,
        public AgentRunStatus $status,
        public string $input,
        public string $output,
        public array $reasoning,
        public array $inferenceCalls,
        public array $toolCalls,
        public array $workflowSteps,
        public AgentRunMetrics $metrics,
    ) {
    }

    /**
     * @param array{name: string, class: string, timestamp: float, data: array<string, mixed>}[] $events
     */
    public static function fromEvents(array $events): self
    {
        $workflowId = null;
        $runId = null;
        $executionAttempt = null;
        $status = AgentRunStatus::Pending;
        $input = '';
        $output = '';
        $reasoning = [];
        $inferenceCalls = [];
        $toolCalls = [];
        $workflowSteps = [];

        $inferenceStarts = [];

        foreach ($events as $event) {
            $name = $event['name'];
            $data = $event['data'];
            $timestamp = $event['timestamp'];

            if (str_starts_with($name, 'workflow-node-')) {
                $workflowSteps[] = self::workflowStep($name, $timestamp, $data);

                if ('workflow-node-end' === $name) {
                    $status = match (self::stringFrom($data, 'outcome')) {
                        'completed', 'succeeded', 'success' => AgentRunStatus::Completed,
                        'failed', 'failure', 'error' => AgentRunStatus::Failed,
                        default => $status,
                    };
                }
            }

            $execution = self::executionFrom($data);
            $workflowId ??= $execution['workflowId'];
            $runId ??= $execution['runId'];
            $executionAttempt ??= $execution['executionAttempt'];

            if ('workflow-start' === $name) {
                $workflowId ??= self::stringFrom($data, 'workflowId');
                $runId ??= self::stringFrom($data, 'runId');
            }

            if ('workflow-end' === $name) {
                $workflowId ??= self::stringFrom($data, 'workflowId');
                $runId ??= self::stringFrom($data, 'runId');
                $executionAttempt ??= self::intFrom($data, 'executionAttempt');
                $status = match (self::stringFrom($data, 'status')) {
                    'failed', 'failure', 'error' => AgentRunStatus::Failed,
                    'completed', 'succeeded', 'success' => AgentRunStatus::Completed,
                    'running' => AgentRunStatus::Running,
                    default => AgentRunStatus::Failed,
                };
                $state = self::arrayFrom($data, 'state');
                $message = self::arrayFrom($state, 'message');
                $ouptut = self::outputFromMessage($message) ?? $output;
            }

            if ('inference-start' === $name) {
                $message = self::arrayFrom($data, 'message');
                $input = self::inputFromMessage($message) ?? $input;
                $inferenceStarts[] = $timestamp;
            }

            if ('inference-stop' === $name) {
                $message = self::arrayFrom($data, 'message');
                $input = self::inputFromMessage($message) ?? $input;
                $response = self::arrayFrom($data, 'response');
                $responseMessage = self::arrayFrom($response, 'message');
                $usage = self::usageFromMessage($responseMessage);
                $output = self::outputFromMessage($responseMessage) ?? $output;
                $reasoning = array_values(array_unique(array_merge(
                    $reasoning,
                    self::reasoningFromMessage($responseMessage),
                )));

                $startedAt = array_pop($inferenceStarts);
                assert(null !== $startedAt, 'Inference stopped without a matching inference start.');
                $inferenceCalls[] = new InferenceCall(
                    input: self::inputFromMessage($message) ?? $input,
                    output: self::outputFromMessage($responseMessage) ?? '',
                    finishReason: FinishReason::fromValue(self::finishReasonFromMessage($responseMessage)),
                    usage: $usage,
                    startedAt: $startedAt,
                    stoppedAt: $timestamp,
                );
            }

            if ('tool-calling' === $name) {
                $tool = self::arrayFrom($data, 'tool');
                $toolCalls[] = PendingToolCall::calling($tool, $timestamp);
            }

            if ('tool-called' === $name) {
                $tool = self::arrayFrom($data, 'tool');
                $toolCalls = self::completeToolCall($toolCalls, $tool, $timestamp);
            }

            if ('message-saved' === $name) {
                $message = self::arrayFrom($data, 'message');
                $output = self::outputFromMessage($message) ?? $output;
                $reasoning = array_values(array_unique(array_merge(
                    $reasoning,
                    self::reasoningFromMessage($message),
                )));
            }
        }

        if (AgentRunStatus::Pending === $status) {
            $agentEndOutcome = array_reduce(
                array_filter(
                    $events,
                    static fn (array $event): bool => 'workflow-node-end' === $event['name']
                        && str_contains((string) self::stringFrom($event['data'], 'node'), 'AgentEndNode'),
                ),
                static fn (?string $outcome, array $event): ?string => self::stringFrom($event['data'], 'outcome') ?? $outcome,
                null,
            );

            $status = match ($agentEndOutcome) {
                'completed', 'succeeded', 'success' => AgentRunStatus::Completed,
                'failed', 'failure', 'error' => AgentRunStatus::Failed,
                default => $status,
            };
        }

        assert(is_string($workflowId) && is_string($runId) && is_int($executionAttempt), 'The event stream does not contain workflow and run identifiers.');
        assert(!empty($input), 'The event stream does not contain a user input.');
        assert(
            !(AgentRunStatus::Completed === $status && empty($output)),
            'A completed agent run must contain a final answer.',
        );

        return new self(
            workflowId: $workflowId,
            runId: $runId,
            executionAttempt: $executionAttempt,
            status: $status,
            input: $input,
            output: $output,
            reasoning: $reasoning,
            inferenceCalls: $inferenceCalls,
            toolCalls: $toolCalls,
            workflowSteps: $workflowSteps,
            metrics: AgentRunMetrics::fromCalls(
                inferenceCalls: $inferenceCalls,
                toolCalls: $toolCalls,
                events: $events,
            ),
        );
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array{workflowId: ?string, runId: ?string, executionAttempt: ?int}
     */
    private static function executionFrom(array $data): array
    {
        $execution = self::arrayFrom($data, 'execution');

        return [
            'workflowId' => self::stringFrom($execution, 'workflowId') ?? self::stringFrom($execution, 'workflow_id'),
            'runId' => self::stringFrom($execution, 'runId') ?? self::stringFrom($execution, 'run_id'),
            'executionAttempt' => self::intFrom($execution, 'executionAttempt') ?? self::intFrom($execution, 'execution_attempt'),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function workflowStep(string $name, float $timestamp, array $data): WorkflowStep
    {
        $node = self::stringFrom($data, 'node') ?? 'unknown';

        return new WorkflowStep(
            type: $name,
            node: $node,
            timestamp: $timestamp,
            status: str_ends_with($name, '-end') ? WorkflowStepStatus::Completed : WorkflowStepStatus::Started,
        );
    }

    /**
     * @param array<string, mixed> $message
     */
    private static function inputFromMessage(array $message): ?string
    {
        if (($message['role'] ?? null) !== 'user') {
            return null;
        }

        $content = $message['content'] ?? null;
        if (is_string($content)) {
            return $content;
        }

        if (is_array($content)) {
            $texts = [];
            foreach ($content as $block) {
                if (!is_array($block) || ($block['type'] ?? null) !== 'text') {
                    continue;
                }
                if (is_string($block['content'] ?? null)) {
                    $texts[] = $block['content'];
                }
            }
            if ([] !== $texts) {
                return implode("\n", $texts);
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $message
     */
    private static function outputFromMessage(array $message): ?string
    {
        if (($message['role'] ?? null) !== 'assistant') {
            return null;
        }

        $content = $message['content'] ?? null;
        if (is_string($content)) {
            return $content;
        }

        if (is_array($content)) {
            $texts = [];
            // TODO: Replace with array_reduce()!
            foreach ($content as $block) {
                if (!is_array($block) || ($block['type'] ?? null) !== 'text') {
                    continue;
                }
                if (is_string($block['content'] ?? null)) {
                    $texts[] = $block['content'];
                }
            }
            if ([] !== $texts) {
                return implode("\n", $texts);
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $message
     *
     * @return string[]
     */
    private static function reasoningFromMessage(array $message): array
    {
        $content = $message['content'] ?? [];
        if (!is_array($content)) {
            return [];
        }

        $reasoning = [];

        // TODO: Replace with array_reduce()!
        foreach ($content as $block) {
            if (!is_array($block) || ($block['type'] ?? null) !== 'reasoning') {
                continue;
            }
            if (is_string($block['content'] ?? null)) {
                $reasoning[] = $block['content'];
            }
        }

        return $reasoning;
    }

    /**
     * @param array<string, mixed> $message
     */
    private static function finishReasonFromMessage(array $message): ?string
    {
        $meta = self::arrayFrom($message, '__meta');

        return self::stringFrom($meta, 'stop_reason');
    }

    /**
     * @param array<string, mixed> $message
     */
    private static function usageFromMessage(array $message): TokenUsage
    {
        $usage = self::arrayFrom($message, 'usage');

        return new TokenUsage(
            promptTokens: self::intFrom($usage, 'input_tokens') ?? self::intFrom($usage, 'promptTokens') ?? 0,
            completionTokens: self::intFrom($usage, 'output_tokens') ?? self::intFrom($usage, 'completionTokens') ?? 0,
            cachedInputTokens: self::intFrom($usage, 'cached_input_tokens') ?? self::intFrom($usage, 'cachedInputTokens') ?? 0,
            reasoningTokens: self::intFrom($usage, 'reasoning_tokens') ?? self::intFrom($usage, 'reasoningTokens') ?? 0,
        );
    }

    /**
     * @param ToolCallSummary[]    $toolCalls
     * @param array<string, mixed> $tool
     *
     * @return ToolCallSummary[]
     */
    private static function completeToolCall(array $toolCalls, array $tool, float $timestamp): array
    {
        $callId = self::stringFrom($tool, 'callId');
        assert(null !== $callId, 'A tool-called event does not contain a call ID.');
        $name = self::stringFrom($tool, 'name');
        assert(null !== $name, 'A tool-called event does not contain a tool name.');
        $result = ToolResult::fromValue(self::arrayOrValueFrom($tool, 'result'));
        $approval = self::stringFrom($tool, 'approval');
        $rejectReason = self::stringFrom($tool, 'rejectReason');
        $status = 'rejected' === $approval || null !== $rejectReason
            ? ToolCallStatus::Failed
            : ToolCallStatus::Success;
        assert(
            array_find(
                $toolCalls,
                static fn (ToolCallSummary $toolCall): bool => $toolCall instanceof PendingToolCall
                    && ($toolCall->callId === $callId || $toolCall->name === $name)
            ) instanceof PendingToolCall,
            'Tool-called event without a matching pending tool-calling event.',
        );

        $pendingIndex = null;

        // TODO: Replace with array_reduce()!
        foreach ($toolCalls as $index => $toolCall) {
            if ($toolCall instanceof PendingToolCall
                && ($toolCall->callId === $callId || $toolCall->name === $name)
            ) {
                $pendingIndex = $index;
                break;
            }
        }

        assert(null !== $pendingIndex);
        /** @var PendingToolCall $pending */
        $pending = $toolCalls[$pendingIndex];
        $toolCalls[$pendingIndex] = CompletedToolCall::fromPending(
            pending: $pending,
            result: $result,
            timestamp: $timestamp,
            status: $status,
        );

        return array_values($toolCalls);
    }

    /**
     * @param array<mixed> $array
     *
     * @return array<string, mixed>
     */
    private static function arrayFrom(array $array, string $key): array
    {
        $value = $array[$key] ?? null;
        if (!is_array($value)) {
            return [];
        }

        $normalized = [];
        foreach ($value as $itemKey => $item) {
            if (is_string($itemKey)) {
                $normalized[$itemKey] = $item;
            }
        }

        return $normalized;
    }

    /**
     * @param array<string, mixed> $array
     */
    private static function arrayOrValueFrom(array $array, string $key): mixed
    {
        return $array[$key] ?? null;
    }

    /**
     * @param array<string, mixed> $array
     */
    private static function stringFrom(array $array, string $key): ?string
    {
        $value = $array[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * @param array<string, mixed> $array
     */
    private static function intFrom(array $array, string $key): ?int
    {
        $value = $array[$key] ?? null;

        return is_int($value) ? $value : null;
    }
}
