<?php

declare(strict_types=1);

namespace App\AI\Rag;

use NeuronAI\RAG\Document;
use NeuronAI\RAG\Embeddings\OllamaEmbeddingsProvider;
use NeuronAI\RAG\Splitter\DelimiterTextSplitter;
use NeuronAI\RAG\VectorStore\FileVectorStore;
use NeuronAI\RAG\VectorStore\Filter\Filter;
use NeuronAI\RAG\VectorStore\Filter\FilterGroup;

final readonly class MarkdownIndexer
{
    public function __construct(
        private OllamaEmbeddingsProvider $embeddings,
        private FileVectorStore $vectorStore,
        private string $storeDirectory,
        private string $embeddingModel = 'mxbai-embed-large:latest',
        private string $storeName = 'cloud-solutions-architect',
    ) {
    }

    /** @return array{files: int, chunks: int} */
    public function index(string $sourceDirectory, bool $rebuild): array
    {
        $sourceDirectory = rtrim($sourceDirectory, '/');
        assert(is_dir($sourceDirectory), 'RAG source directory does not exist.');

        if ($rebuild) {
            $storeFile = $this->storeFilePath();
            if (is_file($storeFile)) {
                unlink($storeFile);
            }
        }

        $splitter = new DelimiterTextSplitter(
            maxLength: 1200,
            separator: "\n\n",
            wordOverlap: 1,
            minLength: 200,
        );

        $files = 0;
        $chunks = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sourceDirectory, \FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            assert($file instanceof \SplFileInfo);
            if (!$file->isFile() || 'md' !== strtolower($file->getExtension())) {
                continue;
            }

            $path = $file->getPathname();
            $content = file_get_contents($path);
            if (false === $content || '' === trim($content)) {
                continue;
            }

            $relativePath = ltrim(substr($path, \strlen($sourceDirectory)), '/');
            $document = new Document($content);
            $document->setSourceType('markdown');
            $document->setSourceName($relativePath);
            $document->setMetadata([
                'relativePath' => $relativePath,
                'modifiedAt' => $file->getMTime(),
            ]);

            $documents = $splitter->splitDocument($document);
            foreach ($documents as $chunk) {
                $images = self::extractImageReferences($chunk->getContent());
                $chunk->setMetadata([
                    'relativePath' => $relativePath,
                    'modifiedAt' => $file->getMTime(),
                    'images' => $images,
                ]);
            }

            if (!$rebuild) {
                $this->vectorStore->delete(FilterGroup::and(
                    Filter::eq('sourceType', 'markdown'),
                    Filter::eq('sourceName', $relativePath),
                ));
            }

            if ([] !== $documents) {
                $this->vectorStore->addDocuments(
                    $this->embeddings->embedDocuments($documents),
                );
            }

            ++$files;
            $chunks += count($documents);
        }

        $manifestDirectory = rtrim($this->storeDirectory, '/');
        if (!is_dir($manifestDirectory)) {
            mkdir($manifestDirectory, 0o755, true);
        }
        file_put_contents(
            $manifestDirectory.'/cloud-solutions-architect-index.json',
            json_encode([
                'sourceDirectory' => $sourceDirectory,
                'storeDirectory' => $manifestDirectory,
                'storeName' => $this->storeName,
                'embeddingModel' => $this->embeddingModel,
                'files' => $files,
                'chunks' => $chunks,
                'indexedAt' => (new \DateTimeImmutable())->format(\DATE_ATOM),
            ], \JSON_PRETTY_PRINT | \JSON_THROW_ON_ERROR),
        );

        return ['files' => $files, 'chunks' => $chunks];
    }

    /** @return string[] */
    private static function extractImageReferences(string $content): array
    {
        $images = [];

        if (preg_match_all('/!\[[^\]]*\]\(([^)\s]+)(?:\s+["\'][^"\']*["\'])?\)/', $content, $matches)) {
            foreach ($matches[1] as $reference) {
                $reference = trim($reference, '<>');
                $reference = urldecode(strtok($reference, '#') ?: $reference);
                if ('' !== $reference && !str_starts_with($reference, 'http://') && !str_starts_with($reference, 'https://')) {
                    $images[] = $reference;
                }
            }
        }

        if (preg_match_all('/<img[^>]+src=["\']([^"\']+)["\']/i', $content, $matches)) {
            foreach ($matches[1] as $reference) {
                $reference = urldecode(strtok($reference, '#') ?: $reference);
                if ('' !== $reference && !str_starts_with($reference, 'http://') && !str_starts_with($reference, 'https://')) {
                    $images[] = $reference;
                }
            }
        }

        return array_values(array_unique($images));
    }

    private function storeFilePath(): string
    {
        return rtrim($this->storeDirectory, '/').'/cloud-solutions-architect.store';
    }
}
