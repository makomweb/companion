<?php

declare(strict_types=1);

namespace App\AI;

use App\AI\Observable\AbstractEvent;
use App\AI\Observable\Dispatcher;
use App\AI\Observable\Finished;
use App\AI\Observable\Received;
use App\AI\Observable\Started;
use App\AI\Profiler\Blackbox;
use NeuronAI\Agent\Interrupt\ApprovalRequest;
use NeuronAI\Chat\Messages\Stream\Chunks\TextChunk;
use NeuronAI\Chat\Messages\UserMessage;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;

#[Autoconfigure(public: true)]
final readonly class ObservableChat
{
    public function __construct(
        private Chat $chat,
        private Dispatcher $dispatcher,
        Blackbox $blackbox,
    ) {
        $blackbox->connect([$chat]);
    }

    /**
     * @param callable(AbstractEvent): void $callback
     */
    public function subscribe(callable $callback): void
    {
        $this->dispatcher->subscribe(AbstractEvent::class, $callback(...));
    }

    /**
     * @param (callable(ApprovalRequest): array<string, 'approve'|'reject'>)|null $onApprovalRequested
     */
    public function submit(UserMessage $message, ?callable $onApprovalRequested = null): void
    {
        $this->dispatcher->dispatch(new Started($message));

        $events = $this->chat->stream($message);

        while (true) {
            foreach ($events as $event) {
                if ($event instanceof TextChunk) {
                    $this->dispatcher->dispatch(new Received($event));
                }
            }

            $state = $events->getReturn();
            if (!$state->isInterrupted()) {
                break;
            }

            $request = $state->getInterruptRequest();
            assert($request instanceof ApprovalRequest, sprintf('Unsupported interrupt "%s".', get_debug_type($request)));
            assert(null !== $onApprovalRequested, 'The agent requested tool approval, but no approval callback was specified.');

            $decisions = $onApprovalRequested($request);
            if (empty($decisions)) {
                break;
            }

            $events = $this->chat
                ->submitApprovalDecisions($decisions)
                ->events();
        }

        $this->dispatcher->dispatch(new Finished());
    }

    public function setThreadId(string $threadId): void
    {
        $this->chat->setThreadId($threadId);
    }
}
