<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\AI\Rag\NotesRag;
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
                foreach ($chat->stream(new UserMessage($message)) as $chunk) {
                    if ($chunk instanceof TextChunk) {
                        self::sendChunk($chunk->content);
                    }
                }

                self::sendDone();
            } catch (\Throwable $exception) {
                self::sendError($exception->getMessage());
            }
        };
    }

    private static function sendChunk(string $chunk): void
    {
        echo 'data: '.json_encode([
            'type' => 'text',
            'content' => $chunk,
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
