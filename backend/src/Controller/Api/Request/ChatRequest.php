<?php

declare(strict_types=1);

namespace App\Controller\Api\Request;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class ChatRequest
{
    /**
     * @param array<string, 'approve'|'reject'>|null $decisions
     */
    public function __construct(
        #[SerializedName('thread_id')]
        public string $threadId,
        public ?string $message = null,
        #[SerializedName('request_id')]
        public ?string $requestId = null,
        #[SerializedName('interrupt_id')]
        public ?int $interruptId = null,
        public ?array $decisions = null,
    ) {
    }

    public function isMessage(): bool
    {
        return null !== $this->message
            && null === $this->requestId
            && null === $this->interruptId
            && null === $this->decisions;
    }

    public function isApproval(): bool
    {
        return null === $this->message
            && null !== $this->requestId
            && null !== $this->interruptId
            && null !== $this->decisions;
    }
}
