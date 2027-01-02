<?php

declare(strict_types=1);

namespace App\AI;

use App\AI\Rag\NotesRag;
use App\Security\CurrentUser;

final readonly class ConversationThread
{
    public function __construct(private CurrentUser $currentUser)
    {
    }

    public function forUser(string $clientThreadId): string
    {
        $user = $this->currentUser->getUser();

        return hash('sha256', json_encode(
            [NotesRag::class, $user->getUserIdentifier(), $clientThreadId],
            \JSON_THROW_ON_ERROR,
        ));
    }
}
