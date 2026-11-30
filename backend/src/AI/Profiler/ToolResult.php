<?php

declare(strict_types=1);

namespace App\AI\Profiler;

final readonly class ToolResult
{
    /**
     * @param ToolResultBlock[] $blocks
     */
    private function __construct(public array $blocks)
    {
    }

    public static function empty(): self
    {
        return new self([]);
    }

    public static function fromValue(mixed $value): self
    {
        if (!is_array($value)) {
            return self::empty();
        }

        /** @var ToolResultBlock[] $blocks */
        $blocks = array_reduce(
            $value,
            static function (array $blocks, mixed $block): array {
                if (!is_array($block)) {
                    return $blocks;
                }

                $type = $block['type'] ?? 'text';
                $content = $block['content'] ?? '';
                if (!is_string($type) || !is_string($content)) {
                    return $blocks;
                }

                $blocks[] = new ToolResultBlock(
                    type: $type,
                    content: $content,
                );

                return $blocks;
            },
            [],
        );

        return new self($blocks);
    }

    public function text(): string
    {
        return implode(\PHP_EOL, array_map(
            static fn (ToolResultBlock $block): string => $block->content,
            $this->blocks,
        ));
    }
}
