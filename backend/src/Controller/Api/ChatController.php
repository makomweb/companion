<?php

declare(strict_types=1);

namespace App\Controller\API;

use App\AI\ConversationThread;
use App\AI\Rag\NotesRag;
use App\Controller\API\DTO\ChatRequest;
use App\Controller\API\DTO\ChatResponse;
use NeuronAI\Agent\Interrupt\ApprovalRequest;
use NeuronAI\Workflow\WorkflowRunSnapshot;
use NeuronAI\Workflow\WorkflowStatus;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/chat', name: 'app_chat', methods: ['POST'])]
class ChatController extends AbstractController
{
    public function __construct(
        private readonly NotesRag $rag,
        private readonly ConversationThread $conversationThread,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $chatRequest = ChatRequest::fromRequest($request);

        return $chatRequest->isApproval()
            ? $this->resume($chatRequest)
            : $this->start($chatRequest);
    }

    private function start(ChatRequest $chatRequest): Response
    {
        assert(!$chatRequest->isApproval(), 'Should not be an approval!');

        return ChatResponse::start(
            $this->rag->for($this->conversationThread->forUser($chatRequest->getThreadId())),
            $chatRequest->getMessage(),
        );
    }

    private function resume(ChatRequest $payload): Response
    {
        assert($payload->isApproval(), 'Must be an approval!');

        $chat = $this->rag->for($this->conversationThread->forUser($payload->getThreadId()));
        $run = $chat->inspect();

        assert($run instanceof WorkflowRunSnapshot);
        assert(WorkflowStatus::Suspended === $run->status);
        assert($run->interrupt instanceof ApprovalRequest);
        assert($run->runId === $payload->getRequestId());
        assert($run->interrupt->getId() === $payload->getInterruptId());

        $pending = $chat->submitApprovalDecisions($payload->getDecisions());

        return ChatResponse::resume($pending);
    }
}
