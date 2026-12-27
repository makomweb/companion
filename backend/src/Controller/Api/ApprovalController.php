<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\AI\ApprovalRegistry;
use App\AI\Rag\NotesRag;
use NeuronAI\Chat\Messages\Stream\Chunks\TextChunk;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/chat/approval', name: 'app_chat_approval', methods: ['POST'])]
final class ApprovalController extends AbstractController
{
    public function __invoke(Request $request): Response
    {
        /** @var array{request_id: string, decisions: array<string, 'approve'|'reject'>} $data */
        $data = $request->toArray();

        $requestId = $data['request_id'] ?? null;
        $decisions = $data['decisions'] ?? [];

        if (empty($requestId) || empty($decisions)) {
            return new JsonResponse(
                ['error' => 'Missing request_id or decisions'],
                Response::HTTP_BAD_REQUEST,
            );
        }

        $key = "approval_{$requestId}";

        // Check if there's a pending chat waiting for this approval
        if (!ApprovalRegistry::hasPending($key)) {
            return new JsonResponse(
                ['error' => 'Approval request not found or already processed'],
                Response::HTTP_NOT_FOUND,
            );
        }

        $pending = ApprovalRegistry::getPending($key);
        if (!$pending) {
            return new JsonResponse(
                ['error' => 'Approval request not found'],
                Response::HTTP_NOT_FOUND,
            );
        }

        /** @var NotesRag $chat */
        $chat = $pending['chat'];
        $threadId = $pending['thread_id'];

        // Store decisions in registry so the stream request can pick them up
        ApprovalRegistry::setDecisions($key, $decisions);

        ApprovalRegistry::removePending($key);

        // Return a streamed response that continues the chat
        $callback = static function () use ($chat, $threadId, $decisions): void {
            set_time_limit(0);

            try {
                // Ensure the chat has the correct thread ID for this conversation
                if (null !== $threadId) {
                    $chat->setThreadId($threadId);
                }

                // Submit the approval decisions and get new events
                $events = $chat->submitApprovalDecisions($decisions)->events();

                // Stream the remaining events
                foreach ($events as $chunk) {
                    if ($chunk instanceof TextChunk) {
                        echo 'data: '.json_encode([
                            'type' => 'text',
                            'content' => $chunk->content,
                        ], \JSON_THROW_ON_ERROR)."\n\n";
                        flush();
                    }
                }

                // Send done signal
                echo 'data: '.json_encode([
                    'type' => 'done',
                ], \JSON_THROW_ON_ERROR)."\n\n";
            } catch (\Throwable $exception) {
                echo 'data: '.json_encode([
                    'type' => 'error',
                    'code' => 'approval_error',
                    'title' => 'Approval konnte nicht verarbeitet werden',
                    'content' => $exception->getMessage(),
                ], \JSON_THROW_ON_ERROR)."\n\n";
            }
        };

        return new StreamedResponse(
            $callback,
            Response::HTTP_OK,
            [
                'Content-Type' => 'text/event-stream',
                'Cache-Control' => 'no-cache',
                'Connection' => 'keep-alive',
                'X-Accel-Buffering' => 'no',
            ],
        );
    }
}
