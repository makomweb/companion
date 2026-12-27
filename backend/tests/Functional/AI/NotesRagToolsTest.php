<?php

declare(strict_types=1);

namespace App\Tests\Functional\AI;

use App\AI\AppToolkit;
use App\AI\Rag\NotesRag;
use NeuronAI\Chat\Messages\SystemMessage;
use NeuronAI\Tools\ToolInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class NotesRagToolsTest extends KernelTestCase
{
    public function test_notesrag_has_app_toolkit(): void
    {
        $container = static::getContainer();
        $notesRag = $container->get(NotesRag::class);

        $reflection = new \ReflectionMethod($notesRag, 'resolveTools');

        $result = $reflection->invoke($notesRag);
        self::assertIsArray($result, 'resolveTools should return array');
        self::assertCount(2, $result, 'resolveTools should return [instructions, tools]');

        $instructions = $result[0];
        $tools = $result[1];

        self::assertInstanceOf(SystemMessage::class, $instructions, 'First element should be SystemMessage');
        self::assertIsArray($tools, 'tools should be an array');
        self::assertNotEmpty($tools, 'resolveTools should return tools');
        self::assertGreaterThan(0, count($tools), 'Should have at least one tool');

        // The AppToolkit.tools() should return individual tools
        foreach ($tools as $tool) {
            self::assertInstanceOf(ToolInterface::class, $tool);
        }

        // Check if instructions have TOOLS-GUIDELINES
        $instructionsText = $instructions->getContent();
        self::assertIsString($instructionsText, 'Instructions content should be string');

        self::assertStringContainsString('TOOLS-GUIDELINES', $instructionsText,
            'Instructions should contain TOOLS-GUIDELINES block');
        self::assertStringContainsString('current_time', $instructionsText,
            'Instructions should mention current_time tool');
    }
}
