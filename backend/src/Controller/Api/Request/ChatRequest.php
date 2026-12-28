<?php

declare(strict_types=1);

namespace App\Controller\Api\Request;

use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[Assert\Callback('validatePayload')]
final readonly class ChatRequest
{
    /**
     * @param array<string, string>|null $decisions
     */
    public function __construct(
        #[SerializedName('thread_id')]
        #[Assert\NotBlank]
        public string $threadId,
        private ?string $message = null,
        #[SerializedName('request_id')]
        private ?string $requestId = null,
        #[SerializedName('interrupt_id')]
        private ?int $interruptId = null,
        #[Assert\All(new Assert\Choice(choices: ['approve', 'reject']))]
        private ?array $decisions = null,
    ) {
    }

    public function payload(): ChatMessage|ChatApproval
    {
        if (
            null !== $this->message
            && null === $this->requestId
            && null === $this->interruptId
            && null === $this->decisions
        ) {
            return new ChatMessage($this->message);
        }

        if (
            null === $this->message
            && null !== $this->requestId
            && '' !== trim($this->requestId)
            && null !== $this->interruptId
            && 0 < $this->interruptId
            && null !== $this->decisions
            && [] !== $this->decisions
            && [] === array_diff($this->decisions, ['approve', 'reject'])
        ) {
            /** @var non-empty-string $requestId */
            $requestId = $this->requestId;
            /** @var array<non-empty-string, 'approve'|'reject'> $decisions */
            $decisions = $this->decisions;

            return new ChatApproval($requestId, $this->interruptId, $decisions);
        }

        throw new \LogicException('Chat request has not been validated.');
    }

    public function validatePayload(ExecutionContextInterface $context): void
    {
        $hasMessage = null !== $this->message;
        $hasApprovalField = null !== $this->requestId
            || null !== $this->interruptId
            || null !== $this->decisions;

        if ($hasMessage === $hasApprovalField) {
            $context
                ->buildViolation('Send either a message or an approval payload.')
                ->addViolation();

            return;
        }

        if ($hasMessage && '' === trim((string) $this->message)) {
            $context
                ->buildViolation('The message must not be empty.')
                ->atPath('message')
                ->addViolation();
        }

        if (!$hasApprovalField) {
            return;
        }

        if (null === $this->requestId || '' === trim($this->requestId)) {
            $context
                ->buildViolation('The request ID must not be empty.')
                ->atPath('requestId')
                ->addViolation();
        }

        if (null === $this->interruptId || 1 > $this->interruptId) {
            $context
                ->buildViolation('The interrupt ID must be a positive integer.')
                ->atPath('interruptId')
                ->addViolation();
        }

        if (null === $this->decisions || [] === $this->decisions) {
            $context
                ->buildViolation('At least one decision is required.')
                ->atPath('decisions')
                ->addViolation();
        }
    }
}
