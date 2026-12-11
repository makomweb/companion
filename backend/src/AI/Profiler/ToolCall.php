<?php

declare(strict_types=1);

namespace App\AI\Profiler;

final readonly class ToolCall
{
    use ArrayHelper;

    private function __construct(
        public Event $start,
        public ?Event $finished = null,
    ) {
        assert('tool-calling' === $start->name);
    }

    public static function calling(Event $event): self
    {
        return new self($event);
    }

    public function complete(Event $event): self
    {
        assert('tool-called' === $event->name);

        $callId = self::extractCallId($event);
        assert($callId === $this->getCallId());

        return new self($this->start, $event);
    }

    public function getCallId(): string
    {
        return self::extractCallId($this->start);
    }

    public static function extractCallId(Event $event): string
    {
        $tool = $event->getValue('tool');
        assert(is_array($tool) && array_key_exists('callId', $tool));
        $callId = $tool['callId'];

        assert(is_string($callId) && !empty($callId));

        return $callId;
    }

    public function getName(): string
    {
        $tool = $this->start->getValue('tool');
        assert(is_array($tool) && array_key_exists('name', $tool));

        $name = $tool['name'];

        assert(is_string($name) && !empty($name));

        return $name;
    }

    public function getDescription(): string
    {
        $tool = $this->start->getValue('tool');
        assert(is_array($tool) && array_key_exists('description', $tool));

        $description = $tool['description'];

        assert(is_string($description) && !empty($description));

        return $description;
    }

    public function getInput(): string
    {
        $tool = $this->start->getValue('tool');

        assert(is_array($tool) && array_key_exists('inputs', $tool));

        $inputs = $tool['inputs'];
        assert(is_array($inputs));

        $values = array_map(
            static function (string $key, mixed $value): string {
                return sprintf(
                    '%s: %s',
                    $key,
                    is_string($value) ? $value : json_encode($value, \JSON_THROW_ON_ERROR),
                );
            },
            array_keys($inputs),
            array_values($inputs)
        );

        return implode(\PHP_EOL, $values);
    }

    public function getOutput(): string
    {
        assert($this->finished instanceof Event);

        $tool = $this->finished->getValue('tool');
        assert(is_array($tool) && array_key_exists('result', $tool));

        $result = $tool['result'];
        if (is_string($result)) {
            return $result;
        }

        assert(is_array($result));

        /** @var string[] $blocks */
        $blocks = array_reduce($result, self::reduceResult(...), []);

        return implode(\PHP_EOL, $blocks);
    }

    public function getStatus(): string
    {
        if ($this->finished instanceof Event) {
            $tool = $this->finished->getValue('tool');
            assert(is_array($tool));
            if (array_key_exists('approval', $tool)) {
                $approval = $tool['approval'] ?? '';

                return ('rejected' === $approval)
                    ? 'failed'
                    : 'success';
            }
        }

        return 'pending';
    }

    public function getDurationMs(): float
    {
        assert($this->finished instanceof Event);

        return ($this->finished->timestamp - $this->start->timestamp) * 1000;
    }

    /**
     * @param string[] $blocks
     *
     * @return string[]
     */
    private static function reduceResult(array $blocks, mixed $block): array
    {
        if (is_array($block)) {
            assert(array_key_exists('type', $block), 'Unknown block type!');
            $type = $block['type'];
            assert('text' === $type, 'Only text blocks are supported at the moment!');
            assert(array_key_exists('content', $block));
            $content = $block['content'];
            assert(is_string($content) && !empty($content), 'Content should be a valid string!');

            return [...$blocks, $content];
        }

        if (is_string($block)) {
            return [...$blocks, $block];
        }

        return $blocks;
    }
}
