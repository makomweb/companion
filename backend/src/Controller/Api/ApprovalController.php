<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\AI\ApprovalRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/chat/approval', name: 'app_chat_approval', methods: ['POST'])]
final class ApprovalController extends AbstractController
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var array{request_id: string, decisions: array<string, 'approve'|'reject'>} $data */
        $data = $request->toArray();

        $requestId = $data['request_id'] ?? null;
        $decisions = $data['decisions'] ?? [];

        if (empty($requestId) || empty($decisions)) {
            return new JsonResponse(
                ['error' => 'Missing request_id or decisions'],
                Response::HTTP_BAD_REQUEST,
            );
        }

        // Store in ApprovalRegistry for the streaming response to pick up
        ApprovalRegistry::set("approval_{$requestId}", $decisions);

        return new JsonResponse(['status' => 'ok']);
    }
}
