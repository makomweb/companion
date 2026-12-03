<?php

declare(strict_types=1);

namespace App\AI\Profiler;

final readonly class InferenceCall
{
    use ArrayHelper;

    private function __construct(
        public Event $start,
        public ?Event $finished = null,
    ) {
        assert('inference-start' === $start->name);
    }

    public static function start(Event $start): self
    {
        return new self($start);
    }

    public function finish(Event $finished): self
    {
        assert('inference-stop' === $finished->name);

        return new self($this->start, $finished);
    }

    public function getModel(): string
    {
        assert($this->finished instanceof Event);

        $provider = $this->finished->getValue('provider');

        assert(is_array($provider));

        $model = $provider['model'];

        assert(is_string($model) && !empty($model));

        return $model;
    }

    public function getInput(): string
    {
        $message = self::arrayValue($this->start->getValue('message'));
        $content = $message['content'];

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

        return '';
    }

    public function getOutput(): string
    {
        $response = $this->getResponse();
        $message = $response['message'];
        assert(is_array($message));

        return self::outputFromMessage($message);
    }

    /** @return array<mixed, mixed> */
    private function getResponse(): array
    {
        assert($this->finished instanceof Event);

        $response = $this->finished->getValue('response');

        assert(is_array($response) && !empty($response));

        return $response;
    }

    /**
     * @param array<mixed, mixed> $message
     */
    private static function outputFromMessage(array $message): string
    {
        if (($message['role'] ?? null) !== 'assistant') {
            return '';
        }

        $content = $message['content'];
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

        return '';
    }

    public function getDurationMs(): float
    {
        assert($this->finished instanceof Event);

        return ($this->finished->timestamp - $this->start->timestamp) * 1000;
    }
}
