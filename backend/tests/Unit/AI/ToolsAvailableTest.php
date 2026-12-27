<?php

declare(strict_types=1);

namespace App\Tests\Unit\AI;

use App\AI\AppToolkit;
use App\AI\Chat;
use App\AI\CurrentTime;
use App\AI\NeuronAdapterInterface;
use App\AI\Profiler\Blackbox;
use App\AI\Rag\NotesRag;
use NeuronAI\Chat\History\InMemoryMessageStore;
use NeuronAI\RAG\VectorStore\FileVectorStore;
use NeuronAI\Testing\FakeAIProvider;
use NeuronAI\Testing\FakeEmbeddingsProvider;
use NeuronAI\Workflow\Persistence\InMemoryPersistence;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

final class ToolsAvailableTest extends TestCase
{
    public function test_chat_tools_returned(): void
    {
        $adapter = $this->createStub(NeuronAdapterInterface::class);
        $adapter->method('createAIProvider')->willReturn(new FakeAIProvider());
        $adapter->method('getMessageStore')->willReturn(new InMemoryMessageStore());
        $adapter->method('getPersistence')->willReturn(new InMemoryPersistence());
        $currentTime = new CurrentTime();
        $adapter->method('getTools')->willReturn([new AppToolkit([$currentTime])]);

        $chat = new Chat($adapter);

        // tools() is protected, so we need to reflect it
        $reflection = new \ReflectionMethod($chat, 'tools');
        $tools = $reflection->invoke($chat);

        self::assertCount(1, $tools);
        self::assertInstanceOf(AppToolkit::class, $tools[0]);
    }

    public function test_notesrag_tools_returned(): void
    {
        $adapter = $this->createStub(NeuronAdapterInterface::class);
        $adapter->method('createAIProvider')->willReturn(new FakeAIProvider());
        $adapter->method('getMessageStore')->willReturn(new InMemoryMessageStore());
        $adapter->method('getVectorStore')->willReturn(new FileVectorStore('/tmp/test-vector-store'));
        $adapter->method('getEmbeddingsProvider')->willReturn(new FakeEmbeddingsProvider());
        $adapter->method('getPersistence')->willReturn(new InMemoryPersistence());
        $currentTime = new CurrentTime();
        $adapter->method('getTools')->willReturn([new AppToolkit([$currentTime])]);

        $normalizer = $this->createStub(NormalizerInterface::class);
        $normalizer->method('normalize')->willReturn([]);
        $blackbox = new Blackbox($normalizer);

        $notesRag = new NotesRag($adapter, '/tmp/sources', $blackbox);

        // tools() is protected, so we need to reflect it
        $reflection = new \ReflectionMethod($notesRag, 'tools');
        $tools = $reflection->invoke($notesRag);

        self::assertCount(1, $tools, 'NotesRag should have same tools as Chat');
        self::assertInstanceOf(AppToolkit::class, $tools[0]);
    }
}
