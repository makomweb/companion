<?php

declare(strict_types=1);

namespace App\Tests\Unit\Controller\API;

use App\AI\Chat;
use App\AI\NeuronAdapterInterface;
use App\Controller\API\DTO\ChatResponse;
use NeuronAI\Chat\History\InMemoryMessageStore;
use NeuronAI\Chat\Messages\AssistantMessage;
use NeuronAI\Chat\Messages\ToolCallMessage;
use NeuronAI\Testing\FakeAIProvider;
use NeuronAI\Tools\Tool;
use NeuronAI\Tools\ToolCall;
use NeuronAI\Tools\ToolOutput;
use NeuronAI\Workflow\Persistence\InMemoryPersistence;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ChatResponseTest extends TestCase
{
    public function test_a_new_chat_instance_can_resume_a_persisted_approval(): void
    {
        $provider = new FakeAIProvider(
            new ToolCallMessage(tools: [new ToolCall('current_time', 'call-1')]),
            new AssistantMessage('It is 12:00.'),
        );
        $messages = new InMemoryMessageStore();
        $persistence = new InMemoryPersistence();
        $toolCalls = 0;
        $tool = new class($toolCalls) extends Tool {
            protected string $name = 'current_time';

            public function __construct(private int &$toolCalls)
            {
            }

            #[\Override]
            protected function approvalPolicy(): string
            {
                return 'Read the server time?';
            }

            public function __invoke(): ToolOutput
            {
                ++$this->toolCalls;

                return ToolOutput::text('12:00');
            }
        };
        $adapter = $this->createStub(NeuronAdapterInterface::class);
        $adapter->method('createAIProvider')->willReturn($provider);
        $adapter->method('getMessageStore')->willReturn($messages);
        $adapter->method('getPersistence')->willReturn($persistence);
        $adapter->method('getTools')->willReturn([$tool]);

        $initialChat = (new Chat($adapter))->for('browser-thread');
        $approvalEvents = $this->readEvents(ChatResponse::start($initialChat, 'What time is it?'));

        self::assertCount(1, $approvalEvents);
        self::assertSame('approval', $approvalEvents[0]['type']);
        self::assertNotEmpty($approvalEvents[0]['request_id']);
        self::assertSame(1, $approvalEvents[0]['interrupt_id']);

        $resumedChat = (new Chat($adapter))->for('browser-thread');
        $run = $resumedChat->inspect();
        self::assertNotNull($run);
        self::assertSame($approvalEvents[0]['request_id'], $run->runId);

        $execution = $resumedChat->submitApprovalDecisions(['call-1' => 'approve']);
        $completionEvents = $this->readEvents(ChatResponse::resume($execution));

        $eventTypes = array_column($completionEvents, 'type');
        self::assertSame('done', end($eventTypes));
        self::assertNotContains('approval', $eventTypes);
        $textChunks = array_map(
            static function (array $event): string {
                self::assertIsString($event['content']);

                return $event['content'];
            },
            array_filter($completionEvents, static fn (array $event): bool => 'text' === $event['type']),
        );
        self::assertSame(
            'It is 12:00.',
            implode('', $textChunks),
        );
        self::assertSame(1, $toolCalls);
        $provider->assertCallCount(2);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function readEvents(StreamedResponse $response): array
    {
        ob_start();
        $response->sendContent();
        $content = (string) ob_get_clean();

        preg_match_all('/^data: (.+)$/m', $content, $matches);

        return array_map(
            static function (string $event): array {
                $decoded = json_decode($event, true, 512, \JSON_THROW_ON_ERROR);
                if (!is_array($decoded)) {
                    throw new \UnexpectedValueException('Expected an SSE JSON object.');
                }

                /** @var array<string, mixed> $decoded */
                return $decoded;
            },
            $matches[1],
        );
    }
}
