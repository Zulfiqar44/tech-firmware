<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Generates a bcrypt hash to use as ADMIN_PASSWORD_HASH in .env.
 *
 * Usage: php bin/console app:hash-password yourNewPassword
 */
#[AsCommand(
    name: 'app:hash-password',
    description: 'Generates a bcrypt hash for use as ADMIN_PASSWORD_HASH in .env'
)]
class HashPasswordCommand extends Command
{
    protected function configure(): void
    {
        $this->addArgument('password', InputArgument::REQUIRED, 'The plain-text password to hash');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $plain = $input->getArgument('password');
        $hash = password_hash($plain, PASSWORD_BCRYPT);

        $io->success('Password hashed successfully.');
        $io->writeln('Copy the line below into your .env or .env.local file:');
        $io->writeln('(The single quotes are required — they prevent $ from being interpreted)');
        $io->writeln('');
        $io->writeln("ADMIN_PASSWORD_HASH='$hash'");
        $io->writeln('');

        return Command::SUCCESS;
    }
}
