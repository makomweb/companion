<?php

declare(strict_types=1);

namespace App\AI\Profiler;

final readonly class RetrievedDocument
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $id,
        public string $content,
        public string $sourceType,
        public string $sourceName,
        public ?float $score,
        public array $metadata,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $id = $data['id'] ?? '';
        $content = $data['content'] ?? '';
        $sourceType = $data['sourceType'] ?? '';
        $sourceName = $data['sourceName'] ?? '';
        $score = $data['score'] ?? null;
        $metadata = $data['metadata'] ?? [];

        assert(is_string($id) || is_int($id));
        assert(is_string($content));
        assert(is_string($sourceType));
        assert(is_string($sourceName));
        assert(\is_float($score) || is_int($score) || null === $score);
        assert(is_array($metadata));

        /** @var array<string, mixed> $metadata */
        return new self(
            id: (string) $id,
            content: $content,
            sourceType: $sourceType,
            sourceName: $sourceName,
            score: null === $score ? null : (float) $score,
            metadata: $metadata,
        );
    }
}
