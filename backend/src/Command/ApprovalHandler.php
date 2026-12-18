<?php

declare(strict_types=1);

namespace App\Command;

use NeuronAI\Agent\Interrupt\Action;
use NeuronAI\Agent\Interrupt\ApprovalRequest;
use Symfony\Component\Console\Style\SymfonyStyle;

final class ApprovalHandler
{
    /**
     * @var array<string, 'approve'|'reject'>
     */
    private array $decisions = [];

    public function __construct(private SymfonyStyle $io)
    {
    }

    /**
     * @return array<string, 'approve'|'reject'>
     */
    public function __invoke(ApprovalRequest $request): array
    {
        return $this->approve(array_filter(
            $request->getActions(),
            static fn (Action $action): bool => $action->isPending(),
        ));
    }

    /**
     * @param Action[] $actions
     *
     * @return array<string, 'approve'|'reject'>
     */
    public function approve(array $actions): array
    {
        return array_reduce($actions, $this->reduce(...), [/* Start empty. */]);
    }

    /**
     * @param array<string, 'approve'|'reject'> $carry
     *
     * @return array<string, 'approve'|'reject'>
     */
    private function reduce(array $carry, Action $action): array
    {
        if (array_key_exists($action->name, $this->decisions)) {
            $carry[$action->id] = $this->decisions[$action->name];
        } else {
            $this->io->note($action->reason ?? $action->description ?? $action->name);

            $carry[$action->id] = $this
                ->io
                ->confirm(sprintf('Allow the "%s" tool call?', $action->name), default: true)
                    ? 'approve'
                    : 'reject';

            $this->decisions[$action->name] = $carry[$action->id];
        }

        return $carry;
    }
}
