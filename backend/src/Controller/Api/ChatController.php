<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\AI\ConversationThread;
use App\AI\Rag\NotesRag;
use App\Controller\Api\Request\ChatRequest;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/chat', name: 'app_chat', methods: ['POST'])]
class ChatController extends AbstractController
{
    public function __construct(
        private readonly NotesRag $rag,
        private readonly ConversationThread $conversationThread,
    ) {
    }

    public function __invoke(
        #[MapRequestPayload] ChatRequest $request,
    ): Response {
        if ('' === trim($request->message) || '' === trim($request->threadId)) {
            return new JsonResponse(
                ['error' => 'Message and thread_id must not be empty.'],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        return ChatResponse::start(
            $this->rag->for($this->conversationThread->forUser($request->threadId)),
            $request->message,
        );
    }
}
