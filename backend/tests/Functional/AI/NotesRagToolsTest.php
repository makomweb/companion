<?php

declare(strict_types=1);

namespace App\Tests\Functional\AI;

use App\AI\AppToolkit;
use App\AI\Rag\NotesRag;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class NotesRagToolsTest extends KernelTestCase
{
    public function test_notesrag_has_appToolkit(): void
    {
        $container = static::getContainer();
        $notesRag = $container->get(NotesRag::class);

        $reflection = new \ReflectionMethod($notesRag, 'resolveTools');
        
        [$instructions, $tools] = $reflection->invoke($notesRag);

        self::assertNotEmpty($tools, 'resolveTools should return tools');
        self::assertGreaterThan(0, count($tools), 'Should have at least one tool');

        // The AppToolkit.tools() should return individual tools
        foreach ($tools as $tool) {
            self::assertNotNull($tool->getName(), 'Each tool should have a name: ' . get_class($tool));
        }

        // Check if instructions have TOOLS-GUIDELINES
        $instructionsText = $instructions->getContent() ?? '';
        
        self::assertStringContainsString('TOOLS-GUIDELINES', $instructionsText, 
            'Instructions should contain TOOLS-GUIDELINES block');
        self::assertStringContainsString('current_time', $instructionsText, 
            'Instructions should mention current_time tool');
    }
}
