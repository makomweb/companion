<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\AI\ApprovalRegistry;
use App\AI\Rag\NotesRag;
use NeuronAI\Agent\Interrupt\Action;
use NeuronAI\Agent\Interrupt\ApprovalRequest;
use NeuronAI\Chat\Messages\Stream\Chunks\TextChunk;
use NeuronAI\Chat\Messages\UserMessage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ChatResponse extends StreamedResponse
{
    /** @param non-empty-string $message */
    private function __construct(NotesRag $chat, string $message)
    {
        parent::__construct(
            callbackOrChunks: self::createCallback($chat, $message),
            status: Response::HTTP_OK,
            headers: self::createHeaders(),
        );
    }

    /** @param array{message: string, thread_id: string} $data */
    public static function create(NotesRag $chat, array $data): self
    {
        $message = $data['message'];
        $threadId = $data['thread_id'];

        assert(!empty($message), 'Message should not be empty!');
        assert(!empty($threadId), 'Thread ID should not be empty!');

        $chat->setThreadId($threadId);

        return new self($chat, $message);
    }

    /** @param non-empty-string $message */
    private static function createCallback(NotesRag $chat, string $message): callable
    {
        return static function () use ($chat, $message): void {
            set_time_limit(0);

            try {
                $events = $chat->stream(new UserMessage($message));

                while (true) {
                    foreach ($events as $chunk) {
                        if ($chunk instanceof TextChunk) {
                            self::sendChunk($chunk->content);
                        }
                    }

                    $state = $events->getReturn();

                    if (!$state->isInterrupted()) {
                        break;
                    }

                    $request = $state->getInterruptRequest();
                    assert($request instanceof ApprovalRequest);

                    // Generate and send approval request to browser
                    // This will create the requestId
                    $pendingActions = array_filter(
                        $request->getActions(),
                        static fn (Action $action): bool => $action->isPending(),
                    );

                    $requestId = uniqid('', true); // No prefix, we'll add it ourselves
                    ChatResponse::sendApprovalRequest(
                        $requestId,
                        $request->getMessage(),
                        $pendingActions,
                    );

                    // Store chat instance BEFORE waiting for decision
                    // So when ApprovalController tries to get it, it's already there
                    $registryKey = "approval_{$requestId}";
                    ApprovalRegistry::setPending($registryKey, $chat, $chat->getThreadId(), $message);

                    // Now wait for the browser to send the approval decision via POST
                    $decisions = self::waitForApprovalDecision($registryKey, $pendingActions);

                    if (empty($decisions)) {
                        break;
                    }

                    $events = $chat->submitApprovalDecisions($decisions)->events();
                }

                self::sendDone();
            } catch (\Throwable $exception) {
                self::sendError($exception->getMessage());
            }
        };
    }

    /**
     * @param Action[] $actions
     *
     * @return array<string, 'approve'|'reject'>
     */
    private static function waitForApprovalDecision(string $registryKey, array $actions): array
    {
        $decisions = [];
        $maxWait = time() + 300; // 5-minute timeout

        while (time() < $maxWait && count($decisions) < count($actions)) {
            if (ApprovalRegistry::hasDecisions($registryKey)) {
                $decisions = ApprovalRegistry::getDecisions($registryKey);
                ApprovalRegistry::removeDecisions($registryKey);
                break;
            }
            usleep(100000); // 100ms
        }

        return $decisions;
    }

    public static function sendChunk(string $chunk): void
    {
        echo 'data: '.json_encode([
            'type' => 'text',
            'content' => $chunk,
        ], \JSON_THROW_ON_ERROR)."\n\n";
        flush();
    }

    /**
     * @param Action[] $actions
     */
    public static function sendApprovalRequest(string $requestId, string $message, array $actions): void
    {
        $actionData = array_map(
            static fn (Action $action): array => [
                'id' => $action->id,
                'name' => $action->name,
                'description' => $action->description,
                'reason' => $action->reason,
            ],
            $actions,
        );

        echo 'data: '.json_encode([
            'type' => 'approval',
            'request_id' => $requestId,
            'message' => $message,
            'actions' => $actionData,
        ], \JSON_THROW_ON_ERROR)."\n\n";
        flush();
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
}
