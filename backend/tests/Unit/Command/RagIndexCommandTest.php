<?php

declare(strict_types=1);

namespace App\Tests\Unit\Command;

use App\Command\RagIndexCommand;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Store\IndexerInterface;
use Symfony\AI\Store\ManagedStoreInterface;
use Symfony\AI\Store\StoreInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class RagIndexCommandTest extends TestCase
{
    #[Test]
    public function indexes_markdown_from_environment_source(): void
    {
        $directory = sys_get_temp_dir().'/companion-rag-'.bin2hex(random_bytes(6));
        mkdir($directory);
        file_put_contents($directory.'/guide.md', '# Guide');

        $indexer = $this->createMock(IndexerInterface::class);
        $indexer
            ->expects(self::once())
            ->method('index')
            ->with($directory, ['strip_formatting' => true]);

        /** @var StoreInterface&ManagedStoreInterface&MockObject $store */
        $store = $this->createMockForIntersectionOfInterfaces([
            StoreInterface::class,
            ManagedStoreInterface::class,
        ]);
        $store->expects(self::once())->method('setup');
        $store->expects(self::never())->method('clear');

        $tester = new CommandTester(new RagIndexCommand(
            $indexer,
            $store,
            $directory,
            sys_get_temp_dir(),
            'mxbai-embed-large:latest',
        ));

        try {
            self::assertSame(Command::SUCCESS, $tester->execute([]));
            self::assertStringContainsString('Indexed 1 Markdown file.', $tester->getDisplay());
        } finally {
            unlink($directory.'/guide.md');
            rmdir($directory);
        }
    }

    #[Test]
    public function rebuild_clears_store_and_uses_source_override(): void
    {
        $directory = sys_get_temp_dir().'/companion-rag-'.bin2hex(random_bytes(6));
        mkdir($directory);

        $indexer = $this->createMock(IndexerInterface::class);
        $indexer
            ->expects(self::once())
            ->method('index')
            ->with($directory, ['strip_formatting' => true]);

        /** @var StoreInterface&ManagedStoreInterface&MockObject $store */
        $store = $this->createMockForIntersectionOfInterfaces([
            StoreInterface::class,
            ManagedStoreInterface::class,
        ]);
        $store->expects(self::once())->method('setup');
        $store->expects(self::once())->method('clear');

        $tester = new CommandTester(new RagIndexCommand(
            $indexer,
            $store,
            '/unused',
            $directory,
            'mxbai-embed-large:latest',
        ));
        try {
            self::assertSame(Command::SUCCESS, $tester->execute([
                '--source' => $directory,
                '--rebuild' => true,
            ]));
        } finally {
            rmdir($directory);
        }
    }

    #[Test]
    public function fails_for_missing_source_directory(): void
    {
        $indexer = $this->createMock(IndexerInterface::class);
        $indexer->expects(self::never())->method('index');
        /** @var StoreInterface&ManagedStoreInterface&MockObject $store */
        $store = $this->createMockForIntersectionOfInterfaces([
            StoreInterface::class,
            ManagedStoreInterface::class,
        ]);
        $store->expects(self::never())->method('clear');
        $store->expects(self::never())->method('setup');

        $tester = new CommandTester(new RagIndexCommand(
            $indexer,
            $store,
            '/missing-rag-source',
            sys_get_temp_dir(),
            'mxbai-embed-large:latest',
        ));

        self::assertSame(Command::FAILURE, $tester->execute([]));
        self::assertStringContainsString('Source directory not found', $tester->getDisplay());
    }
}
