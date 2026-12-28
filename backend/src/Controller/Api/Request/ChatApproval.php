<?php

declare(strict_types=1);

namespace App\Controller\Api\Request;

final readonly class ChatApproval
{
    /**
     * @param array<non-empty-string, 'approve'|'reject'> $decisions
     */
    public function __construct(
        public string $requestId,
        public int $interruptId,
        public array $decisions,
    ) {
    }
}
