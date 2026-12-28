<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\AI\ConversationThread;
use App\AI\Rag\NotesRag;
use App\Controller\Api\Request\ChatApproval;
use App\Controller\Api\Request\ChatMessage;
use App\Controller\Api\Request\ChatRequest;
use NeuronAI\Agent\Interrupt\ApprovalRequest;
use NeuronAI\Exceptions\InputTranslationException;
use NeuronAI\Exceptions\WorkflowException;
use NeuronAI\Workflow\WorkflowStatus;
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
        $payload = $request->payload();
        if ($payload instanceof ChatMessage) {
            return ChatResponse::start(
                $this->rag->for($this->conversationThread->forUser($request->threadId)),
                $payload->content,
            );
        }

        return $this->resume($request->threadId, $payload);
    }

    private function resume(string $threadId, ChatApproval $approval): Response
    {
        $chat = $this->rag->for($this->conversationThread->forUser($threadId));
        $run = $chat->inspect();

        if (
            null === $run
            || WorkflowStatus::Suspended !== $run->status
            || $run->runId !== $approval->requestId
            || !$run->interrupt instanceof ApprovalRequest
            || $run->interrupt->getId() !== $approval->interruptId
        ) {
            return new JsonResponse(
                ['error' => 'Approval request not found or already processed.'],
                Response::HTTP_CONFLICT,
            );
        }

        try {
            $execution = $chat->submitApprovalDecisions($approval->decisions);
            return ChatResponse::resume($execution);
        } catch (InputTranslationException $exception) {
            return new JsonResponse(
                ['error' => $exception->getMessage()],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        } catch (WorkflowException $exception) {
            return new JsonResponse(
                ['error' => $exception->getMessage()],
                Response::HTTP_CONFLICT,
            );
        }
    }
}
