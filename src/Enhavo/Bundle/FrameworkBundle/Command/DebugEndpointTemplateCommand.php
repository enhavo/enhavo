<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\FrameworkBundle\Command;

use Enhavo\Bundle\FrameworkBundle\Endpoint\Template\TemplateEndpointCollector;
use Enhavo\Bundle\FrameworkBundle\Endpoint\Template\TemplateEndpointFilter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'debug:endpoint:template',
    description: 'Show all template endpoints',
)]
class DebugEndpointTemplateCommand extends Command
{
    public function __construct(
        private TemplateEndpointCollector $collector,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('search', InputArgument::OPTIONAL, 'Fulltext search')
            ->addOption('template', null, InputOption::VALUE_REQUIRED, 'Template name')
            ->addOption('path', null, InputOption::VALUE_REQUIRED, 'Route path')
            ->addOption('route', null, InputOption::VALUE_REQUIRED, 'Route name')
            ->addOption('description', null, InputOption::VALUE_REQUIRED, 'Description')
            ->addOption('list', null, InputOption::VALUE_NONE, 'Show as list')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $filter = new TemplateEndpointFilter(
            $input->getArgument('search'),
            $input->getOption('template'),
            $input->getOption('path'),
            $input->getOption('route'),
            $input->getOption('description'),
        );

        $output->writeln('Show all template routes');

        if ($input->getOption('list')) {
            $this->showList($output, $filter);
        } else {
            $this->showTable($output, $filter);
        }

        return Command::SUCCESS;
    }

    private function showTable(OutputInterface $output, TemplateEndpointFilter $filter): void
    {
        $entries = $this->collector->collect($filter);

        $table = new Table($output);
        $table->setHeaders(['Path', 'Route', 'Template', 'Description', 'Variants']);

        foreach ($entries as $entry) {
            $table->addRow([$entry->getPath(), $entry->getRouteName(), $entry->getTemplate(), $entry->getDescription(), $this->formatVariant($entry->getVariants())]);
        }

        $table->render();
    }

    private function showList(OutputInterface $output, TemplateEndpointFilter $filter): void
    {
        $entries = $this->collector->collect($filter);

        foreach ($entries as $entry) {
            $output->writeln('----------------------');
            $output->writeln(sprintf('Path: %s', $entry->getPath()));
            $output->writeln(sprintf('Route: %s', $entry->getRouteName()));
            $output->writeln(sprintf('Template: %s', $entry->getTemplate()));
            $output->writeln(sprintf('Description: %s', $entry->getDescription()));

            if (count($entry->getVariants())) {
                $output->writeln(sprintf("Variants:\n%s", $this->formatVariant($entry->getVariants())));
            }
        }

        $output->writeln('----------------------');
    }

    private function formatVariant($variants)
    {
        $variantDescription = [];
        foreach ($variants as $condition => $description) {
            if ($description) {
                $variantDescription[] = sprintf('%s (%s)', $condition, $description);
            } else {
                $variantDescription[] = sprintf('%s', $condition);
            }
        }

        return implode("\n", $variantDescription);
    }
}
