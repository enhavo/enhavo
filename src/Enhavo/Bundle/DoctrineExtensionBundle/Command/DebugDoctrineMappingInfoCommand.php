<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\DoctrineExtensionBundle\Command;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadataInfo;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'debug:doctrine:mapping',
    description: 'Show mapping infos of an entity',
)]
class DebugDoctrineMappingInfoCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('name', InputArgument::REQUIRED, 'FQCN of the entity')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $className = $input->getArgument('name');

        $classMetadata = $this->em->getClassMetadata($className);

        $data = [
            'Name' => $classMetadata->name,
            'Inheritance Type' => [
                ClassMetadataInfo::INHERITANCE_TYPE_NONE => 'None',
                ClassMetadataInfo::INHERITANCE_TYPE_JOINED => 'Joined',
                ClassMetadataInfo::INHERITANCE_TYPE_SINGLE_TABLE => 'SingleTable',
                ClassMetadataInfo::INHERITANCE_TYPE_TABLE_PER_CLASS => 'TablePerClass',
            ][$classMetadata->inheritanceType],
        ];

        foreach ($data as $key => $value) {
            $output->writeln(sprintf('%s: <info>%s</info>', $key, $value));
        }

        return Command::SUCCESS;
    }
}
