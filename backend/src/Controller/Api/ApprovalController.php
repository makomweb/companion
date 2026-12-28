<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\AI\ConversationThread;
use App\AI\Rag\NotesRag;
use App\Controller\Api\Request\ApprovalDecisionRequest;
use NeuronAI\Agent\Interrupt\ApprovalRequest;
use NeuronAI\Exceptions\InputTranslationException;
use NeuronAI\Exceptions\WorkflowException;
use NeuronAI\Workflow\WorkflowStatus;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/chat/approval', name: 'app_chat_approval', methods: ['POST'])]
final class ApprovalController extends AbstractController
{
    public function __construct(
        private readonly NotesRag $rag,
        private readonly ConversationThread $conversationThread,
    ) {
    }

    public function __invoke(
        #[MapRequestPayload] ApprovalDecisionRequest $request,
        #[CurrentUser] UserInterface $user,
    ): Response {
        if (
            '' === trim($request->threadId)
            || '' === trim($request->requestId)
            || $request->interruptId < 1
            || [] === $request->decisions
        ) {
            return new JsonResponse(
                ['error' => 'Invalid approval request.'],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $threadId = $this->conversationThread->forUser($user, $request->threadId);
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
            $execution = $chat->submitApprovalDecisions($request->decisions);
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
