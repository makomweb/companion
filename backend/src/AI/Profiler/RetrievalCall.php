<?php

declare(strict_types=1);

namespace App\AI\Profiler;

final readonly class RetrievalCall
{
    private function __construct(
        public Event $start,
        public ?Event $finished = null,
    ) {
        assert('rag-retrieving' === $start->name);
    }

    public static function start(Event $event): self
    {
        return new self($event);
    }

    public function finish(Event $event): self
    {
        assert('rag-retrieved' === $event->name);

        return new self($this->start, $event);
    }

    public function getQuestion(): string
    {
        $question = $this->start->getValue('question');
        assert(is_array($question));

        $content = $question['content'];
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

            return [] === $texts ? '' : implode("\n", $texts);
        }

        return '';
    }

    /** @return RetrievedDocument[] */
    public function getDocuments(): array
    {
        assert($this->finished instanceof Event);
        $data = $this->finished->getValue('documents');

        assert(is_array($data));

        /** @phpstan-ignore-next-line because of types! */
        return array_map(static fn (array $document) => RetrievedDocument::fromArray($document), $data);
    }

    public function getDurationMs(): float
    {
        assert($this->finished instanceof Event);

        return ($this->finished->timestamp - $this->start->timestamp) * 1000;
    }
}
