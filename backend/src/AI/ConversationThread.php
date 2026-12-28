<?php

declare(strict_types=1);

namespace App\AI;

use App\AI\Rag\NotesRag;
use Symfony\Component\Security\Core\User\UserInterface;

final readonly class ConversationThread
{
    public function forUser(UserInterface $user, string $clientThreadId): string
    {
        return hash('sha256', json_encode(
            [NotesRag::class, $user->getUserIdentifier(), $clientThreadId],
            \JSON_THROW_ON_ERROR,
        ));
    }
}
