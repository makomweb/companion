<?php

declare(strict_types=1);

namespace App\Controller\Api;

use NeuronAI\Agent\Agent;
use NeuronAI\Agent\AgentState;
use NeuronAI\Agent\Interrupt\Action;
use NeuronAI\Agent\Interrupt\ApprovalRequest;
use NeuronAI\Chat\Messages\Stream\Chunks\TextChunk;
use NeuronAI\Chat\Messages\UserMessage;
use NeuronAI\Workflow\PendingExecution;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ChatResponse extends StreamedResponse
{
    /**
     * @param \Generator<int, object, mixed, AgentState> $events
     */
    private function __construct(\Generator $events)
    {
        parent::__construct(
            callbackOrChunks: self::createCallback($events),
            status: Response::HTTP_OK,
            headers: self::createHeaders(),
        );
    }

    public static function start(Agent $chat, string $message): self
    {
        return new self($chat->stream(new UserMessage($message)));
    }

    /**
     * @param PendingExecution<AgentState> $execution
     */
    public static function resume(PendingExecution $execution): self
    {
        return new self($execution->events());
    }

    /**
     * @param \Generator<int, object, mixed, AgentState> $events
     */
    private static function createCallback(\Generator $events): callable
    {
        return static function () use ($events): void {
            set_time_limit(0);

            try {
                foreach ($events as $chunk) {
                    if ($chunk instanceof TextChunk) {
                        self::sendChunk($chunk->content);
                    }
                }

                $state = $events->getReturn();

                if (!$state->isInterrupted()) {
                    self::sendDone();

                    return;
                }

                $request = $state->getInterruptRequest();
                if (!$request instanceof ApprovalRequest) {
                    throw new \UnexpectedValueException(sprintf('Unsupported interrupt "%s".', get_debug_type($request)));
                }

                self::sendApprovalRequest($state, $request);
            } catch (\Throwable $exception) {
                self::sendError($exception->getMessage());
            }
        };
    }

    public static function sendChunk(string $chunk): void
    {
        echo 'data: '.json_encode([
            'type' => 'text',
            'content' => $chunk,
        ], \JSON_THROW_ON_ERROR)."\n\n";
        flush();
    }

    public static function sendApprovalRequest(AgentState $state, ApprovalRequest $request): void
    {
        $requestId = $state->getRunId();
        if (null === $requestId) {
            throw new \LogicException('An interrupted agent run must have a run ID.');
        }

        /** @var Action[] $pendingActions */
        $pendingActions = array_values(array_filter(
            $request->getActions(),
            static fn (Action $action): bool => $action->isPending(),
        ));
        $actionData = array_map(
            static fn (Action $action): array => [
                'id' => $action->id,
                'name' => $action->name,
                'description' => $action->description,
                'reason' => $action->reason,
            ],
            $pendingActions,
        );

        echo 'data: '.json_encode([
            'type' => 'approval',
            'request_id' => $requestId,
            'interrupt_id' => $request->getId(),
            'message' => $request->getMessage(),
            'actions' => $actionData,
        ], \JSON_THROW_ON_ERROR)."\n\n";
        flush();
    }

    /**
     * @return array<string, string>
     */
    private static function createHeaders(): array
    {
        return [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ];
    }

    private static function sendDone(): void
    {
        echo 'data: '.json_encode([
            'type' => 'done',
        ], \JSON_THROW_ON_ERROR)."\n\n";
    }

    private static function sendError(string $message): void
    {
        $code = 'chat_error';
        $title = 'Chat konnte nicht beantwortet werden';
        $detail = $message;

        if (str_contains($message, 'exceeds the available context size')) {
            $code = 'context_limit_exceeded';
            $title = 'Kontextlimit erreicht';
            $detail = 'Die Anfrage enthält zusammen mit dem Verlauf und den gefundenen Quellen zu viele Tokens. '
                .'Bitte starte einen neuen Chat oder stelle eine kürzere, präzisere Frage.';
        } elseif (preg_match('/available context size \((\d+) tokens\)/', $message, $matches)) {
            $detail = 'Das Modell kann maximal '.$matches[1].' Tokens verarbeiten.';
        }

        echo 'data: '.json_encode([
            'type' => 'error',
            'code' => $code,
            'title' => $title,
            'content' => $detail,
            'detail' => $message,
        ], \JSON_THROW_ON_ERROR)."\n\n";
    }
}
