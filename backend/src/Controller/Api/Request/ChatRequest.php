<?php

declare(strict_types=1);

namespace App\Controller\Api\Request;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class ChatRequest
{
    public function __construct(
        public string $message,
        #[SerializedName('thread_id')]
        public string $threadId,
    ) {
    }
}
