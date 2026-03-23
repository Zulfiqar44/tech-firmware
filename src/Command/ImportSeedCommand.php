<?php

namespace App\Command;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Imports all software versions from data/seed.sql into the database.
 *
 * Usage: php bin/console app:import-seed
 */
#[AsCommand(
    name: 'app:import-seed',
    description: 'Imports firmware software versions from data/seed.sql into the database.'
)]
class ImportSeedCommand extends Command
{
    public function __construct(
        private readonly Connection $connection,
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('force', null, InputOption::VALUE_NONE, 'Skip confirmation prompt');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $seedFile = $this->projectDir . '/data/seed.sql';
        if (!file_exists($seedFile)) {
            $io->error('Seed file not found: ' . $seedFile);
            return Command::FAILURE;
        }

        if (!$input->getOption('force')) {
            $confirmed = $io->confirm(
                'This will DELETE all existing software versions and re-import from seed.sql. Continue?',
                false
            );
            if (!$confirmed) {
                $io->warning('Aborted.');
                return Command::SUCCESS;
            }
        }

        $sql = file_get_contents($seedFile);
        $statements = array_filter(
            array_map('trim', explode(";\n", $sql)),
            fn ($s) => !empty($s) && !str_starts_with(ltrim($s), '--')
        );

        $count = 0;
        foreach ($statements as $statement) {
            if (empty(trim($statement))) continue;
            $this->connection->executeStatement($statement);
            if (str_starts_with(ltrim($statement), 'INSERT')) {
                $count++;
            }
        }

        $io->success(sprintf('Successfully imported %d software versions.', $count));
        return Command::SUCCESS;
    }
}
