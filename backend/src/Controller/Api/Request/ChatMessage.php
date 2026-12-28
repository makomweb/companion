<?php

declare(strict_types=1);

namespace App\Controller\Api\Request;

final readonly class ChatMessage
{
    public function __construct(public string $content)
    {
    }
}
