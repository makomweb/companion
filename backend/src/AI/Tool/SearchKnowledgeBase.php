<?php

declare(strict_types=1);

namespace App\AI\Tool;

use Symfony\AI\Agent\Toolbox\Attribute\AsTool;
use Symfony\AI\Store\RetrieverInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

#[AsTool(
    name: 'search_knowledge_base',
    description: 'Search the indexed knowledge base for relevant source passages.',
)]
final readonly class SearchKnowledgeBase
{
    public function __construct(
        #[Target('rag')]
        private RetrieverInterface $retriever,
    ) {
    }

    public function __invoke(string $query, int $maxItems = 5): string
    {
        $results = [];

        foreach ($this->retriever->retrieve($query, ['maxItems' => max(1, min($maxItems, 20))]) as $document) {
            $metadata = $document->getMetadata();
            $text = $metadata->getText();

            if (null === $text || '' === trim($text)) {
                continue;
            }

            $source = $metadata->getSource() ?? (string) $document->getId();
            $score = $document->getScore();
            $results[] = sprintf(
                "[%s%s]\n%s",
                $source,
                null === $score ? '' : sprintf(' | score: %.3f', $score),
                $text,
            );
        }

        return [] === $results
            ? 'No relevant documents found.'
            : implode("\n\n", $results);
    }
}
