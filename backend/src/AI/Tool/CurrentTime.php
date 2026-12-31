<?php

declare(strict_types=1);

namespace App\AI\Tool;

use NeuronAI\Tools\Tool;
use NeuronAI\Tools\ToolOutput;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.neuron_tool')]
final class CurrentTime extends Tool
{
    protected string $name = 'current_time';

    protected ?string $description = 'Read the current server date and time. '
        .'The value is returned in ISO 8601 format.';

    public function __construct(
        private readonly ?\DateTimeImmutable $currentTime = null,
    ) {
    }

    protected function approvalPolicy(): string
    {
        return 'Is the agent allowed to determine the current time of the server?';
    }

    public function __invoke(): ToolOutput
    {
        $currentTime = $this->currentTime ?? new \DateTimeImmutable();

        return ToolOutput::text($currentTime->format(\DateTimeInterface::ATOM));
    }
}
