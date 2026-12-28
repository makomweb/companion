<?php

declare(strict_types=1);

namespace App\Controller\Api\Request;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class ApprovalDecisionRequest
{
    /**
     * @param array<string, 'approve'|'reject'> $decisions
     */
    public function __construct(
        #[SerializedName('thread_id')]
        public string $threadId,
        #[SerializedName('request_id')]
        public string $requestId,
        #[SerializedName('interrupt_id')]
        public int $interruptId,
        public array $decisions,
    ) {
    }
}
