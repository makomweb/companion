<?php

declare(strict_types=1);

namespace App\Tests\Unit\Controller\API\Request;

use App\Assert\AssertException;
use App\Controller\API\DTO\ChatRequest;
use PHPUnit\Framework\TestCase;

final class ChatRequestTest extends TestCase
{
    public function test_it_distinguishes_a_message_request(): void
    {
        $request = new ChatRequest([
            'thread_id' => 'thread-1',
            'message' => 'Hello',
        ]);

        self::assertFalse($request->isApproval());
        self::assertSame('thread-1', $request->getThreadId());
        self::assertSame('Hello', $request->getMessage());
    }

    public function test_it_distinguishes_an_approval_request(): void
    {
        $request = new ChatRequest([
            'thread_id' => 'thread-1',
            'request_id' => 'run-1',
            'interrupt_id' => 1,
            'decisions' => ['call-1' => 'approve'],
        ]);

        self::assertTrue($request->isApproval());
        self::assertSame('run-1', $request->getRequestId());
        self::assertSame(1, $request->getInterruptId());
        self::assertSame(['call-1' => 'approve'], $request->getDecisions());
    }

    public function test_it_rejects_invalid_decisions(): void
    {
        $request = new ChatRequest([
            'thread_id' => 'thread-1',
            'request_id' => 'run-1',
            'interrupt_id' => 1,
            'decisions' => ['call-1' => 'invalid'],
        ]);

        $this->expectException(AssertException::class);

        $request->getDecisions();
    }
}
