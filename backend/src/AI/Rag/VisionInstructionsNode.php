<?php

declare(strict_types=1);

namespace App\AI\Rag;

use NeuronAI\Agent\AgentState;
use NeuronAI\Agent\Events\AIInferenceEvent;
use NeuronAI\Chat\Enums\MediaType;
use NeuronAI\Chat\Enums\SourceType;
use NeuronAI\Chat\Messages\ContentBlocks\ImageContent;
use NeuronAI\Chat\Messages\ContentBlocks\TextContent;
use NeuronAI\RAG\Document;
use NeuronAI\RAG\Events\DocumentsProcessedEvent;
use NeuronAI\Workflow\Node;

class VisionInstructionsNode extends Node
{
    public function __construct(
        private string $sourceDirectory,
        private int $maxImages = 2,
    ) {
    }

    public function __invoke(DocumentsProcessedEvent $event, AgentState $state): AIInferenceEvent
    {
        $context = "<EXTRA-CONTEXT>\n";
        $images = [];

        foreach ($event->documents as $document) {
            assert($document instanceof Document);
            $sourceName = $document->getSourceName();
            $context .= "Source Name: {$sourceName}\nContent:\n{$document->getContent()}\n\n";

            $metadata = $document->getMetadata();
            $references = $metadata['images'] ?? [];
            if (!is_array($references)) {
                continue;
            }

            foreach ($references as $reference) {
                if (!is_string($reference) || '' === $reference) {
                    continue;
                }

                $imagePath = $this->resolveImagePath($sourceName, $reference);
                if (null === $imagePath) {
                    continue;
                }

                $base64 = base64_encode((string) file_get_contents($imagePath));
                $mediaType = $this->mediaTypeFor($imagePath);
                if ('' !== $base64 && null !== $mediaType) {
                    $images[] = new ImageContent(
                        content: $base64,
                        sourceType: SourceType::BASE64,
                        mediaType: $mediaType,
                    );
                }

                if (count($images) >= $this->maxImages) {
                    break 2;
                }
            }
        }

        $context .= '</EXTRA-CONTEXT>';
        $state->request->context[] = new TextContent($context);
        foreach ($images as $image) {
            $state->request->context[] = $image;
        }

        return AIInferenceEvent::fromRequest($state->request);
    }

    private function resolveImagePath(string $sourceName, string $reference): ?string
    {
        $imagePath = str_starts_with($reference, '/')
            ? rtrim($this->sourceDirectory, '/').'/'.ltrim($reference, '/')
            : rtrim($this->sourceDirectory, '/').'/'.\dirname($sourceName).'/'.$reference;

        $realPath = realpath($imagePath);
        if (false === $realPath || !is_file($realPath)) {
            return null;
        }

        $sourceRoot = realpath($this->sourceDirectory);
        if (false === $sourceRoot || (!str_starts_with($realPath, rtrim($sourceRoot, '/').'/') && $realPath !== $sourceRoot)) {
            return null;
        }

        return $realPath;
    }

    private function mediaTypeFor(string $path): ?MediaType
    {
        return match (strtolower(pathinfo($path, \PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => MediaType::JPEG,
            'png' => MediaType::PNG,
            'gif' => MediaType::GIF,
            'webp' => MediaType::WEBP,
            default => null,
        };
    }
}
