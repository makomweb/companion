<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\AI\ConversationThread;
use App\AI\Rag\NotesRag;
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
        if ('' === trim($request->threadId)) {
            return new JsonResponse(
                ['error' => 'thread_id must not be empty.'],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        if ($request->isMessage()) {
            if ('' === trim((string) $request->message)) {
                return new JsonResponse(
                    ['error' => 'message must not be empty.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                );
            }

            return ChatResponse::start(
                $this->rag->for($this->conversationThread->forUser($request->threadId)),
                (string) $request->message,
            );
        }

        if ($request->isApproval()) {
            return $this->resume($request);
        }

        return new JsonResponse(
            ['error' => 'Send either message or request_id, interrupt_id and decisions.'],
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    private function resume(ChatRequest $request): Response
    {
        $decisions = $request->decisions;

        if (
            '' === trim((string) $request->requestId)
            || 1 > (int) $request->interruptId
            || null === $decisions
            || [] === $decisions
        ) {
            return new JsonResponse(
                ['error' => 'Invalid approval request.'],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $threadId = $this->conversationThread->forUser($request->threadId);
        $chat = $this->rag->for($threadId);
        $run = $chat->inspect();

        if (
            null === $run
            || WorkflowStatus::Suspended !== $run->status
            || $run->runId !== $request->requestId
            || !$run->interrupt instanceof ApprovalRequest
            || $run->interrupt->getId() !== $request->interruptId
        ) {
            return new JsonResponse(
                ['error' => 'Approval request not found or already processed.'],
                Response::HTTP_CONFLICT,
            );
        }

        try {
            $execution = $chat->submitApprovalDecisions($decisions);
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

        return ChatResponse::resume($execution);
    }
}
