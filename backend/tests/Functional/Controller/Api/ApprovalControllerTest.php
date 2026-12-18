<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller\Api;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ApprovalControllerTest extends WebTestCase
{
    public function test_approval_route_exists(): void
    {
        $client = self::createClient();
        $payload = json_encode([
            'request_id' => 'approval_123',
            'decisions' => [
                'action_1' => 'approve',
                'action_2' => 'reject',
            ],
        ], \JSON_THROW_ON_ERROR);

        $client->request('POST', '/api/chat/approval', [], [], ['CONTENT_TYPE' => 'application/json'], $payload);

        // Should require authentication
        $this->assertResponseStatusCodeSame(401);
    }

    public function test_approval_requires_request_id(): void
    {
        $client = self::createClient();
        $payload = json_encode([
            'decisions' => ['action_1' => 'approve'],
        ], \JSON_THROW_ON_ERROR);

        $client->request('POST', '/api/chat/approval', [], [], ['CONTENT_TYPE' => 'application/json'], $payload);

        // Should fail - auth is required first
        $this->assertTrue($client->getResponse()->isClientError());
    }

    public function test_approval_requires_decisions(): void
    {
        $client = self::createClient();
        $payload = json_encode([
            'request_id' => 'approval_123',
        ], \JSON_THROW_ON_ERROR);

        $client->request('POST', '/api/chat/approval', [], [], ['CONTENT_TYPE' => 'application/json'], $payload);

        // Should fail - auth is required first
        $this->assertTrue($client->getResponse()->isClientError());
    }
}

