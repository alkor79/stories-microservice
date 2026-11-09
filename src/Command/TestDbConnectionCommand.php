<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Doctrine\DBAL\Connection;

#[AsCommand(
    name: 'test-db-connection',
    description: 'Add a short description for your command',
)]
class TestDbConnectionCommand extends Command
{
    private Connection $connection; 

    public function __construct(Connection $connection)
    {
        parent::__construct();
         $this->connection = $connection;
    
    }

    protected function configure(): void
    {
        $this
            ->addArgument('arg1', InputArgument::OPTIONAL, 'Argument description')
            ->addOption('option1', null, InputOption::VALUE_NONE, 'Option description')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $this->connection->connect();
            $output->writeln('<info>Successfully connected to database!</info>');
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $output->writeln('<error>Connection failed</error>');
            $output->writeln(sprintf('Error: %s', $e->getMessage()));
            return Command::FAILURE;
        }
    }
}
