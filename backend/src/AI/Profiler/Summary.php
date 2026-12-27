<?php

declare(strict_types=1);

namespace App\AI\Profiler;

use NeuronAI\Agent\Nodes\AgentEndNode;
use NeuronAI\Agent\Nodes\AgentStartNode;
use NeuronAI\RAG\Nodes\PreProcessNode;

final readonly class Summary
{
    /** @param Event[] $events */
    private function __construct(private array $events)
    {
    }

    public static function create(Blackbox $blackBox): self
    {
        return new self($blackBox->events);
    }

    public function getInstructions(): string
    {
        $request = $this->getRequest();
        assert(array_key_exists('instructions', $request));

        $instructions = $request['instructions'];
        assert(is_array($instructions));
        assert(array_key_exists('role', $instructions));
        assert('system' === $instructions['role']);
        assert(array_key_exists('content', $instructions));

        $content = $instructions['content'];
        assert(is_array($content));

        /** @var list<string> $items */
        $items = array_reduce(
            $content,
            static function (array $carry, mixed $item): array {
                assert(is_array($item));
                assert(array_key_exists('type', $item));

                $type = $item['type'];
                assert(is_string($type));
                assert('text' === $type, sprintf('Unsupported content type "%s"!', $type));
                assert(array_key_exists('content', $item));

                $content = $item['content'];
                assert(is_string($content));

                return [...$carry, $content];
            },
            [/* empty initially */]
        );

        return implode(\PHP_EOL, $items);
    }

    public function getInput(): string
    {
        $request = $this->getRequest();
        assert(array_key_exists('messages', $request));

        $messages = $request['messages'];
        assert(is_array($messages));

        /** @var list<string> $items */
        $items = array_reduce(
            $messages,
            static function (array $carry, mixed $message): array {
                assert(is_array($message));
                assert(array_key_exists('role', $message));

                $role = $message['role'];
                assert(is_string($role));
                assert(in_array($role, ['user', 'assistant'], strict: false), sprintf('Unsupported role "%s"!', $role));
                assert(array_key_exists('content', $message));

                $content = $message['content'];
                assert(is_array($content));

                $items = array_map(
                    static function (mixed $item): string {
                        assert(is_array($item));
                        assert(array_key_exists('type', $item), 'No type!');

                        $type = $item['type'];
                        assert(is_string($type));
                        assert('text' === $type, sprintf('Unsupported content type "%s"!', $type));
                        assert(array_key_exists('content', $item));
                        $value = $item['content'];

                        assert(is_string($value));

                        return $value;
                    },
                    $content
                );

                return [...$carry, ...$items];
            },
            [/* empty initially */]
        );

        return implode(\PHP_EOL, $items);
    }

    /** @return array<string, mixed> */
    private function getRequest(): array
    {
        $start = array_find(
            $this->events,
            static function (Event $e): bool {
                if ('workflow-node-end' === $e->name) {
                    if (array_key_exists('node', $e->data)) {
                        $node = $e->getValue('node');
                        assert(is_string($node) && !empty($node));

                        return in_array($node, [AgentStartNode::class, PreProcessNode::class], strict: true);
                    }
                }

                return false;
            }
        );
        assert($start instanceof Event);
        assert(array_key_exists('state', $start->data));

        $state = $start->data['state'];
        assert(is_array($state));
        assert(array_key_exists('request', $state));

        /** @var array<string, mixed> $request */
        $request = $state['request'];
        assert(is_array($request));

        return $request;
    }

    public function getOutput(): string
    {
        $result = $this->getResult();

        return $result['text'];
    }

    public function getReasoning(): string
    {
        $result = $this->getResult();

        return $result['reasoning'];
    }

    public function getDurationMs(): float
    {
        $first = array_first($this->events);
        assert($first instanceof Event);

        $last = array_last($this->events);
        assert($last instanceof Event);

        return ($last->timestamp - $first->timestamp) * 1000;
    }

    /**
     * @return array{
     *     input_tokens: int,
     *     output_tokens: int,
     *     cached_input_tokens: int,
     *     reasoning_tokens: int
     * }
     */
    public function getUsage(): array
    {
        $end = array_find(
            array_reverse($this->events),
            static fn (Event $event): bool => 'workflow-node-end' === $event->name,
        );
        assert($end instanceof Event);

        $state = $end->data['state'];
        assert(is_array($state));

        $message = $state['message'];
        assert(is_array($message));

        $usage = $message['usage'];
        assert(is_array($usage));

        $inputTokens = $usage['input_tokens'];
        $outputTokens = $usage['output_tokens'];
        $cachedInputTokens = $usage['cached_input_tokens'];
        $reasoningTokens = $usage['reasoning_tokens'];

        assert(is_int($inputTokens));
        assert(is_int($outputTokens));
        assert(is_int($cachedInputTokens));
        assert(is_int($reasoningTokens));

        return [
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'cached_input_tokens' => $cachedInputTokens,
            'reasoning_tokens' => $reasoningTokens,
        ];
    }

    /**
     * @return array{text: string, reasoning: string}
     */
    private function getResult(): array
    {
        $end = array_find(
            $this->events,
            static function (Event $e): bool {
                if ('workflow-node-end' === $e->name) {
                    return false;
                }
                if (!array_key_exists('node', $e->data)) {
                    return false;
                }
                $node = $e->getValue('node');
                assert(is_string($node) && !empty($node));

                return AgentEndNode::class === $node;
            }
        );
        assert($end instanceof Event);
        assert(array_key_exists('state', $end->data));

        $state = $end->data['state'];
        assert(is_array($state));
        assert(array_key_exists('message', $state));

        $message = $state['message'];
        assert(is_array($message));
        assert(array_key_exists('role', $message));
        assert('assistant' === $message['role']);
        assert(array_key_exists('content', $message));

        $content = $message['content'];
        assert(is_array($content));

        return array_reduce($content, self::reduceResult(...), ['text' => '', 'reasoning' => '']);
    }

    /**
     * @param array{text: string, reasoning: string} $result
     *
     * @return array{text: string, reasoning: string}
     */
    private static function reduceResult(array $result, mixed $block): array
    {
        assert(is_array($block));
        assert(array_key_exists('type', $block));
        if ('reasoning' === $block['type']) {
            assert(array_key_exists('content', $block));
            $content = $block['content'];
            assert(is_string($content));

            return [
                ...$result,
                'reasoning' => $content,
            ];
        }
        if ('text' === $block['type']) {
            assert(array_key_exists('content', $block));
            $content = $block['content'];
            assert(is_string($content));

            return [
                ...$result,
                'text' => $content,
            ];
        }

        return $result;
    }

    /**
     * @return RetrievalCall[]
     */
    public function getRetrievalCalls(): array
    {
        return array_reduce($this->events, self::reduceRetrievalCalls(...), []);
    }

    /**
     * @param RetrievalCall[] $carry
     *
     * @return RetrievalCall[]
     */
    private static function reduceRetrievalCalls(array $carry, Event $event): array
    {
        if ('rag-retrieving' === $event->name) {
            return [...$carry, RetrievalCall::start($event)];
        }
        if ('rag-retrieved' === $event->name) {
            return array_map(
                static fn (RetrievalCall $call) => !$call->finished ? $call->finish($event) : $call,
                $carry
            );
        }

        return $carry;
    }

    /** @return ToolCall[] */
    public function getToolCalls(): array
    {
        return array_reduce($this->events, self::reduceToolCalls(...), []);
    }

    /** @return InferenceCall[] */
    public function getInferenceCalls(): array
    {
        return array_reduce($this->events, self::reduceInferenceCalls(...), []);
    }

    /**
     * @param InferenceCall[] $carry
     *
     * @return InferenceCall[]
     */
    private static function reduceInferenceCalls(array $carry, Event $event): array
    {
        if ('inference-start' === $event->name) {
            return [...$carry, InferenceCall::start($event)];
        }
        if ('inference-stop' === $event->name) {
            return array_map(
                static fn (InferenceCall $call) => !$call->finished ? $call->finish($event) : $call,
                $carry
            );
        }

        return $carry;
    }

    /**
     * @param ToolCall[] $carry
     *
     * @return ToolCall[]
     */
    private static function reduceToolCalls(array $carry, Event $event): array
    {
        $name = $event->name;
        if ('tool-calling' === $name) {
            return [...$carry, ToolCall::calling($event)];
        }

        if ('tool-called' === $name) {
            return self::completeToolCall($carry, $event);
        }

        return $carry;
    }

    /**
     * @param ToolCall[] $calls
     *
     * @return ToolCall[]
     */
    private static function completeToolCall(array $calls, Event $event): array
    {
        $callId = ToolCall::extractCallId($event);

        return array_map(
            static fn (ToolCall $call): ToolCall => $call->getCallId() === $callId
                ? $call->complete($event)
                : $call,
            $calls,
        );
    }
}
