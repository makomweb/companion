<?php

declare(strict_types=1);

namespace App\Tests\Unit\Command;

use App\Command\ApprovalHandler;
use NeuronAI\Agent\Interrupt\Action;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;

final class ChatEventHandlerTest extends TestCase
{
    /**
     * @return iterable<string, array{string, 'approve'|'reject'}>
     */
    public static function answers(): iterable
    {
        yield 'enter' => ["\n", 'approve'];
        yield 'yes' => ["yes\n", 'approve'];
        yield 'no' => ["no\n", 'reject'];
    }

    #[Test]
    #[DataProvider('answers')]
    public function it_translates_console_answers(string $answer, string $decision): void
    {
        $stream = fopen('php://temp', 'w+');
        self::assertIsResource($stream);
        fwrite($stream, $answer);
        rewind($stream);

        $input = new ArrayInput([]);
        $input->setStream($stream);
        $handler = new ApprovalHandler(new SymfonyStyle($input, new BufferedOutput()));

        self::assertSame(
            ['call-1' => $decision],
            $handler->approve([
                new Action('call-1', 'current_time', reason: 'Read the server time?'),
            ]),
        );
    }

    #[Test]
    public function it_auto_rejects_repeated_rejections_for_the_same_tool(): void
    {
        $stream = fopen('php://temp', 'w+');
        self::assertIsResource($stream);
        fwrite($stream, "no\n");
        rewind($stream);

        $input = new ArrayInput([]);
        $input->setStream($stream);
        $handler = new ApprovalHandler(new SymfonyStyle($input, new BufferedOutput()));

        self::assertSame(
            ['call-1' => 'reject'],
            $handler->approve([
                new Action('call-1', 'current_time', reason: 'Read the server time?'),
            ]),
        );
        self::assertSame(
            ['call-2' => 'reject'],
            $handler->approve([
                new Action('call-2', 'current_time', reason: 'Read the server time?'),
            ]),
        );
    }
}
