<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\AI\ConversationThread;
use App\AI\Rag\NotesRag;
use App\Controller\Api\Request\ChatRequestPayload;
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
        $payload = ChatRequestPayload::fromRequest($request);

        return !$payload->isApproval()
            ? $this->start($payload)
            : $this->resume($payload);
    }

    private function start(ChatRequestPayload $payload): Response
    {
        assert(!$payload->isApproval(), 'Should not be an approval!');

        return ChatResponse::start(
            $this->rag->for($this->conversationThread->forUser($payload->getThreadId())),
            $payload->getMessage(),
        );
    }

    private function resume(ChatRequestPayload $payload): Response
    {
        assert($payload->isApproval(), 'Must be an approval!');

        $chat = $this->rag->for($this->conversationThread->forUser($payload->getThreadId()));
        $run = $chat->inspect();

        assert($run instanceof WorkflowRunSnapshot);
        assert(WorkflowStatus::Suspended === $run->status);
        assert($run->interrupt instanceof ApprovalRequest);
        assert($run->runId === $payload->getRequestId());
        assert($run->interrupt->getId() === $payload->getInterruptId());

        $execution = $chat->submitApprovalDecisions($payload->getDecisions());

        return ChatResponse::resume($execution);
    }
}
