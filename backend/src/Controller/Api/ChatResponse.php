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
    private function __construct(NotesRag $chat, string $message, StreamingApprovalHandler $approvalHandler)
    {
        parent::__construct(
            callbackOrChunks: self::createCallback($chat, $message, $approvalHandler),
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

        $approvalHandler = new StreamingApprovalHandler();

        return new self($chat, $message, $approvalHandler);
    }

    /** @param non-empty-string $message */
    private static function createCallback(NotesRag $chat, string $message, StreamingApprovalHandler $approvalHandler): callable
    {
        return static function () use ($chat, $message, $approvalHandler): void {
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

                    // Wait for approval decision from browser
                    // This will generate the requestId and store it
                    $decisions = $approvalHandler($request);

                    // Now get the requestId that was generated
                    $requestId = $approvalHandler->getRequestId();

                    // Store chat instance so approval request can continue the stream
                    ApprovalRegistry::setPending("approval_{$requestId}", $chat, $chat->getThreadId(), $message);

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

/**
 * Streams approval requests and polls for decisions via request-scoped registry.
 * Browser sends decisions to ApprovalController, which populates ApprovalRegistry.
 */
final class StreamingApprovalHandler
{
    private ?string $requestId = null;

    /**
     * @return array<string, 'approve'|'reject'>
     */
    public function __invoke(ApprovalRequest $request): array
    {
        $this->requestId = uniqid('approval_', true);
        $pendingActions = array_filter(
            $request->getActions(),
            static fn (Action $action): bool => $action->isPending(),
        );

        ChatResponse::sendApprovalRequest(
            $this->requestId,
            $request->getMessage(),
            $pendingActions,
        );

        return $this->waitForDecision($this->requestId, $pendingActions);
    }

    public function getRequestId(): ?string
    {
        return $this->requestId;
    }

    /**
     * @param Action[] $actions
     *
     * @return array<string, 'approve'|'reject'>
     */
    private function waitForDecision(string $requestId, array $actions): array
    {
        $decisions = [];
        $maxWait = time() + 300; // 5-minute timeout
        $key = "approval_{$requestId}";

        while (time() < $maxWait && count($decisions) < count($actions)) {
            if (ApprovalRegistry::hasDecisions($key)) {
                $decisions = ApprovalRegistry::getDecisions($key);
                ApprovalRegistry::removeDecisions($key);
                break;
            }
            usleep(100000); // 100ms
        }

        return $decisions;
    }
}
