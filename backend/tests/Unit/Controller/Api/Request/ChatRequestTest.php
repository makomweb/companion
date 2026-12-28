<?php

declare(strict_types=1);

namespace App\Tests\Unit\Controller\Api\Request;

use App\Controller\Api\Request\ChatApproval;
use App\Controller\Api\Request\ChatMessage;
use App\Controller\Api\Request\ChatRequest;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

final class ChatRequestTest extends TestCase
{
    public function test_it_distinguishes_a_message_request(): void
    {
        $request = new ChatRequest('thread-1', 'Hello');

        $payload = $request->payload();
        self::assertInstanceOf(ChatMessage::class, $payload);
        self::assertSame('Hello', $payload->content);
    }

    public function test_it_distinguishes_an_approval_request(): void
    {
        $request = new ChatRequest(
            threadId: 'thread-1',
            requestId: 'run-1',
            interruptId: 1,
            decisions: ['call-1' => 'approve'],
        );

        $payload = $request->payload();
        self::assertInstanceOf(ChatApproval::class, $payload);
        self::assertSame('run-1', $payload->requestId);
        self::assertSame(1, $payload->interruptId);
        self::assertSame(['call-1' => 'approve'], $payload->decisions);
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

        $validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();

        self::assertNotCount(0, $validator->validate($request));
    }

    public function test_it_validates_approval_values(): void
    {
        $request = new ChatRequest(
            threadId: 'thread-1',
            requestId: '',
            interruptId: 0,
            decisions: ['call-1' => 'invalid'],
        );
        $validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();

        $violations = $validator->validate($request);

        self::assertGreaterThanOrEqual(3, count($violations));
    }
}
