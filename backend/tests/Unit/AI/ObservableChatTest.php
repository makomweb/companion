<?php

declare(strict_types=1);

namespace App\Tests\Unit\AI;

use App\AI\Chat;
use App\AI\NeuronAdapterInterface;
use App\AI\Observable\AbstractEvent;
use App\AI\Observable\Dispatcher;
use App\AI\Observable\ListenerRegistry;
use App\AI\Observable\Received;
use App\AI\ObservableChat;
use App\AI\Profiler\Blackbox;
use NeuronAI\Agent\Interrupt\ApprovalRequest;
use NeuronAI\Chat\History\InMemoryMessageStore;
use NeuronAI\Chat\Messages\AssistantMessage;
use NeuronAI\Chat\Messages\ToolCallMessage;
use NeuronAI\Chat\Messages\UserMessage;
use NeuronAI\Testing\FakeAIProvider;
use NeuronAI\Tools\Tool;
use NeuronAI\Tools\ToolCall;
use NeuronAI\Tools\ToolOutput;
use NeuronAI\Workflow\Persistence\InMemoryPersistence;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

final class ObservableChatTest extends TestCase
{
    /**
     * @return iterable<string, array{'approve'|'reject', int, int}>
     */
    public static function decisions(): iterable
    {
        yield 'approve' => ['approve', 1, 2];
        yield 'reject' => ['reject', 0, 2];
    }

    /** @param 'approve'|'reject' $decision */
    #[Test]
    #[DataProvider('decisions')]
    public function it_resumes_the_suspended_tool_call(
        string $decision,
        int $expectedToolCalls,
        int $expectedProviderCalls,
    ): void {
        $provider = new FakeAIProvider(
            new ToolCallMessage(tools: [new ToolCall('current_time', 'call-1')]),
            new AssistantMessage('Done.'),
        );
        $calls = 0;
        $recordCall = static function () use (&$calls): void {
            ++$calls;
        };
        $tool = new class($recordCall) extends Tool {
            protected string $name = 'current_time';

            public function __construct(private readonly \Closure $recordCall)
            {
            }

            #[\Override]
            protected function approvalPolicy(): string
            {
                return 'Read the server time?';
            }

            public function __invoke(): ToolOutput
            {
                ($this->recordCall)();

                return ToolOutput::text('12:00:00');
            }
        };
        $adapter = $this->createStub(NeuronAdapterInterface::class);
        $adapter->method('createAIProvider')->willReturn($provider);
        $adapter->method('getMessageStore')->willReturn(new InMemoryMessageStore());
        $adapter->method('getPersistence')->willReturn(new InMemoryPersistence());
        $adapter->method('getTools')->willReturn([$tool]);

        $normalizer = $this->createStub(NormalizerInterface::class);
        $normalizer->method('normalize')->willReturn([]);
        $observable = new ObservableChat(
            new Chat($adapter),
            new Dispatcher(new ListenerRegistry()),
            new Blackbox($normalizer),
        );
        $observable->setThreadId($decision.'-test');

        $output = '';
        $observable->subscribe(static function (AbstractEvent $event) use (&$output): void {
            if ($event instanceof Received) {
                $output .= (string) $event;
            }
        });

        $handled = false;
        $observable->submit(
            new UserMessage('What time is it?'),
            static function (ApprovalRequest $request) use ($decision, &$handled): array {
                $handled = true;
                $actions = $request->getActions();

                return [$actions[0]->id => $decision];
            },
        );

        self::assertTrue($handled);
        self::assertSame('Done.', $output);
        self::assertSame($expectedToolCalls, $calls);
        $provider->assertCallCount($expectedProviderCalls);
    }
}
