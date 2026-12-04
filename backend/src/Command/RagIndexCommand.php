<?php

declare(strict_types=1);

namespace App\Command;

use Symfony\AI\Store\IndexerInterface;
use Symfony\AI\Store\ManagedStoreInterface;
use Symfony\AI\Store\StoreInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Finder\Finder;

#[AsCommand(
    name: 'app:rag:index',
    description: 'Index Markdown documents with Symfony AI.',
)]
final class RagIndexCommand extends Command
{
    public function __construct(
        #[Target('rag')]
        private readonly IndexerInterface $indexer,
        #[Target('rag')]
        private readonly StoreInterface $store,
        #[Autowire(env: 'RAG_SOURCE_DIRECTORY')]
        private readonly string $sourceDirectory,
        #[Autowire(env: 'RAG_STORE_DIRECTORY')]
        private readonly string $storeDirectory,
        #[Autowire(env: 'RAG_EMBEDDING_MODEL')]
        private readonly string $embeddingModel,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('source', null, InputOption::VALUE_REQUIRED, 'Markdown source directory')
            ->addOption('rebuild', null, InputOption::VALUE_NONE, 'Clear the vector store before indexing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $source = $input->getOption('source');
        $sourceDirectory = is_string($source) ? $source : $this->sourceDirectory;

        if (!is_dir($sourceDirectory)) {
            $io->error(sprintf('Source directory not found: %s', $sourceDirectory));

            return Command::FAILURE;
        }

        if (!is_dir($this->storeDirectory) && !mkdir($this->storeDirectory, 0o755, true) && !is_dir($this->storeDirectory)) {
            $io->error(sprintf('Cannot create store directory: %s', $this->storeDirectory));

            return Command::FAILURE;
        }

        assert($this->store instanceof ManagedStoreInterface);
        $this->store->setup();

        if ($input->getOption('rebuild')) {
            $this->store->clear();
            $io->note('Cleared the RAG vector store.');
        }

        $files = iterator_count(
            (new Finder())
                ->files()
                ->in($sourceDirectory)
                ->name('*.md')
                ->sortByName(),
        );

        $io->title('RAG index');
        $io->definitionList(
            ['Source' => $sourceDirectory],
            ['Embedding model' => $this->embeddingModel],
            ['Markdown files' => (string) $files],
        );

        $this->indexer->index($sourceDirectory, ['strip_formatting' => true]);

        $io->success(sprintf(
            'Indexed %d Markdown file%s.',
            $files,
            1 === $files ? '' : 's',
        ));

        return Command::SUCCESS;
    }
}
