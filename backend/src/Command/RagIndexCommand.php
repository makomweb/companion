<?php

declare(strict_types=1);

namespace App\Command;

use App\AI\Rag\MarkdownIndexer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:rag:index',
    description: 'Index the Markdown sources for retrieval.',
)]
final class RagIndexCommand extends Command
{
    public function __construct(
        private readonly MarkdownIndexer $indexer,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('sources', null, InputOption::VALUE_REQUIRED, 'Markdown source directory', default: 'rag-sources')
            ->addOption('rebuild', null, InputOption::VALUE_NONE, 'Remove the existing vector store before indexing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $sources = $input->getOption('sources');
        assert(is_string($sources) && !empty($sources));
        $rebuild = (bool) $input->getOption('rebuild');

        if (!is_dir($sources)) {
            $io->error(sprintf('Source directory not found: %s', $sources));

            return Command::FAILURE;
        }

        $io->title('RAG index');
        $io->text(sprintf('Source: %s', $sources));
        $io->text($rebuild ? 'Mode: rebuild' : 'Mode: incremental');

        $result = $this->indexer->index($sources, $rebuild);

        $io->success(sprintf(
            'Indexed %d Markdown files into %d chunks.',
            $result['files'],
            $result['chunks'],
        ));

        return Command::SUCCESS;
    }
}
