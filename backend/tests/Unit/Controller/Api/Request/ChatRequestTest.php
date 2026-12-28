<?php

declare(strict_types=1);

namespace App\Tests\Unit\Controller\Api\Request;

use App\Controller\Api\Request\ChatRequest;
use PHPUnit\Framework\TestCase;

final class ChatRequestTest extends TestCase
{
    public function test_it_distinguishes_a_message_request(): void
    {
        $request = new ChatRequest('thread-1', 'Hello');

        self::assertTrue($request->isMessage());
        self::assertFalse($request->isApproval());
    }

    public function test_it_distinguishes_an_approval_request(): void
    {
        $request = new ChatRequest(
            threadId: 'thread-1',
            requestId: 'run-1',
            interruptId: 1,
            decisions: ['call-1' => 'approve'],
        );

        self::assertFalse($request->isMessage());
        self::assertTrue($request->isApproval());
    }

    public function test_it_rejects_mixed_payloads(): void
    {
        $request = new ChatRequest(
            threadId: 'thread-1',
            message: 'Hello',
            requestId: 'run-1',
            interruptId: 1,
            decisions: ['call-1' => 'approve'],
        );

        self::assertFalse($request->isMessage());
        self::assertFalse($request->isApproval());
    }
}
