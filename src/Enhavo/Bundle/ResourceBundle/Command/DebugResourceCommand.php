<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Yaml\Yaml;

#[AsCommand(
    name: 'debug:resource',
    description: 'Show all resources',
)]
class DebugResourceCommand extends Command
{
    public function __construct(
        private readonly array $resources,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('name', InputArgument::OPTIONAL, 'Name of the resource')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $name = $input->getArgument('name');

        foreach ($this->resources as $key => $resource) {
            if (str_starts_with($key, $name)) {
                $output->writeln('------------------------------------------------------------');
                $output->writeln(sprintf('Name: <info>%s</info>', $key));
                $output->writeln('------------------------------------------------------------');
                $lines = explode("\n", Yaml::dump($resource, 4));
                foreach ($lines as $line) {
                    $output->writeln('  '.$line);
                }
            }
        }

        return Command::SUCCESS;
    }
}
