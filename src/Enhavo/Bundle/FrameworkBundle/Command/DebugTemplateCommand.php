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

use Enhavo\Bundle\FrameworkBundle\Template\TemplateResolverInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'debug:template',
    description: 'Show resolved template',
)]
class DebugTemplateCommand extends Command
{
    public function __construct(
        private readonly TemplateResolverInterface $templateResolver,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('template', InputArgument::REQUIRED, 'To resolved template')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $templateName = $input->getArgument('template');
        $template = $this->templateResolver->resolve($templateName);

        $output->writeln(sprintf('Template path: "<info>%s</info>"', $templateName));
        $output->writeln(sprintf('Resolved path: "<info>%s</info>"', $template));

        return Command::SUCCESS;
    }
}
