<?php

declare(strict_types=1);

namespace App\Tests\Integration\Command;

use App\Command\InstallCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;

final class InstallCommandTest extends TestCase
{
    public function testExecuteRunsExpectedCommandsInOrder(): void
    {
        $calls = [];

        $application = new Application();
        $application->setAutoExit(false);
        $application->addCommand($this->createStubCommand('doctrine:database:create', $calls, [
            new InputOption('if-not-exists', null, InputOption::VALUE_NONE),
        ]));
        $application->addCommand($this->createStubCommand('doctrine:migrations:migrate', $calls));
        $application->addCommand($this->createStubCommand('doctrine:fixtures:load', $calls));

        $command = new InstallCommand();
        $application->addCommand($command);

        $tester = new CommandTester($application->find('app:install'));
        $status = $tester->execute([]);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertSame([
            'doctrine:database:create',
            'doctrine:migrations:migrate',
            'doctrine:fixtures:load',
        ], $calls);
    }

    /**
     * @param list<string>      $calls
     * @param list<InputOption> $options
     */
    private function createStubCommand(string $name, array &$calls, array $options = []): Command
    {
        return new class($name, $calls, $options) extends Command {
            /**
             * @param list<string>      $calls
             * @param list<InputOption> $options
             */
            public function __construct(
                private readonly string $commandName,
                private array &$calls,
                private readonly array $options,
            ) {
                parent::__construct($commandName);
            }

            protected function configure(): void
            {
                foreach ($this->options as $option) {
                    $this->getDefinition()->addOption($option);
                }
            }

            protected function execute(InputInterface $input, OutputInterface $output): int
            {
                $this->calls[] = $this->commandName;

                return Command::SUCCESS;
            }
        };
    }
}
