<?php

declare(strict_types=1);

namespace App\Controller\API\DTO;

use App\Assert\Assert;
use Symfony\Component\HttpFoundation\Request;

final readonly class ChatRequest
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(private array $data)
    {
    }

    public static function fromRequest(Request $request): self
    {
        /** @var array<string, mixed> $data */
        $data = $request->toArray();

        return new self($data);
    }

    public function getThreadId(): string
    {
        $id = $this->data['thread_id'];
        assert(is_string($id) && !empty($id), 'Should be a valid thread ID!');

        return $id;
    }

    public function getRequestId(): string
    {
        assert($this->isApproval(), 'Must be an approval!');
        $id = $this->data['request_id'];
        assert(is_string($id) && !empty($id), 'Should be a valid request ID!');

        return $id;
    }

    public function isApproval(): bool
    {
        return !empty($this->data['decisions']);
    }

    public function getMessage(): string
    {
        assert(!$this->isApproval(), 'Should not be an approval!');
        $message = $this->data['message'];
        assert(is_string($message) && !empty($message), 'Should be a valid message!');

        return $message;
    }

    public function getInterruptId(): int
    {
        assert($this->isApproval(), 'Must be an approval!');
        $id = $this->data['interrupt_id'];
        assert(is_int($id), 'Should be a valid interrupt ID!');

        return $id;
    }

    /** @return array<non-empty-string, 'approve'|'reject'> */
    public function getDecisions(): array
    {
        assert($this->isApproval(), 'Must be an approval!');

        $decisions = $this->data['decisions'];
        assert(is_array($decisions), 'Decisions should be an array!');

        foreach ($decisions as $key => $value) {
            Assert::that(
                is_string($key) && !empty($key) && in_array($value, ['approve', 'reject'], strict: true),
                'Decisions should map action IDs to approve or reject!',
            );

            assert(
                is_string($key) && !empty($key) && in_array($value, ['approve', 'reject'], strict: true),
                'Decisions should map action IDs to approve or reject!',
            );
        }

        /** @var array<non-empty-string, 'approve'|'reject'> $decisions */
        return $decisions;
    }
}
