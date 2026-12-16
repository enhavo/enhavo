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

use Enhavo\Bundle\FrameworkBundle\Tool\Tool;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolManager;
use Enhavo\Bundle\FrameworkBundle\Tool\TypeToolbox;
use Enhavo\Component\Type\FactoryInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Completion\CompletionInput;
use Symfony\Component\Console\Completion\CompletionSuggestions;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Shows a tool of enhavo_framework.tools as the AI agent sees it, plus its type and options.
 * Groups, permission and enabled are shown but not applied, so every configured tool can be described.
 */
#[AsCommand(
    name: 'ai:tool:describe',
    description: 'Show the definition, type and options of a configured tool',
)]
class AiToolDescribeCommand extends Command
{
    public function __construct(
        private readonly array $config,
        private readonly FactoryInterface $factory,
        private readonly ToolManager $toolManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('key', InputArgument::REQUIRED, 'Key of the tool in enhavo_framework.tools');
    }

    public function complete(CompletionInput $input, CompletionSuggestions $suggestions): void
    {
        if ($input->mustSuggestArgumentValuesFor('key')) {
            $suggestions->suggestValues(array_keys($this->config));
        }
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $key = $input->getArgument('key');

        if (!isset($this->config[$key])) {
            $io->error(sprintf('Tool "%s" does not exist.', $key));
            $io->listing(array_keys($this->config) ?: ['(no tools configured)']);

            return Command::FAILURE;
        }

        /** @var Tool $tool */
        $tool = $this->factory->create($this->config[$key], $key);
        $definition = $tool->getDefinition();
        $type = $tool->getType();

        // what the agent gets with every request, see ToolManager::getToolbox()
        $sentDescription = $definition->lazySchema ? $this->toolManager->getLazyDescription($definition) : trim($definition->description ?? $definition->name);
        $sentParameters = $definition->lazySchema ? $this->toolManager->getLazyParameters($definition) : $definition->getParameters();

        $summary = [
            ['Name' => $definition->name],
            ['Description' => null !== $definition->description ? trim($definition->description) : '-'],
            ['Type' => sprintf('%s (%s)', $type::getName() ?? '-', $type::class)],
            ['Groups' => $this->format($tool->getGroups())],
            ['Permission' => $this->format($tool->getPermission())],
            ['Enabled' => $this->format($tool->isEnabled())],
            ['Lazy schema' => $definition->lazySchema ? 'yes, the agent fetches the full schema with '.TypeToolbox::SCHEMA_TOOL : 'no'],
        ];
        if ($definition->lazySchema) {
            $summary[] = ['Lazy description' => sprintf("%s\n(%d chars)", $sentDescription, mb_strlen($sentDescription))];
        }

        $io->title(sprintf('Tool "%s"', $key));
        $io->definitionList(...$summary);

        $io->section('Size (characters)');
        $rows = [
            ['Description, sent with every request', mb_strlen($sentDescription)],
            [$definition->lazySchema ? 'Lazy parameters, sent with every request' : 'Parameters, sent with every request', mb_strlen($this->encode($sentParameters))],
            ['Total with every request', mb_strlen($sentDescription) + mb_strlen($this->encode($sentParameters))],
        ];
        if ($definition->lazySchema) {
            $rows[] = [sprintf('Full schema, returned by %s', TypeToolbox::SCHEMA_TOOL), mb_strlen($this->encode($definition->getParameters()))];
        }
        $io->table(['Part', 'Characters'], $rows);

        $io->section('Options');
        $io->table(['Option', 'Value'], array_map(
            fn ($option, $value) => [$option, $this->format($value)],
            array_keys($tool->getOptions()),
            $tool->getOptions(),
        ));

        if ($definition->lazySchema) {
            $io->section('Lazy parameters, sent with every request');
            $output->writeln(json_encode($this->toolManager->getLazyParameters($definition), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        }

        $io->section($definition->lazySchema ? sprintf('Parameters (JSON schema, returned by %s)', TypeToolbox::SCHEMA_TOOL) : 'Parameters (JSON schema)');
        $output->writeln(json_encode($definition->getParameters(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return Command::SUCCESS;
    }

    /**
     * JSON as it is sent to the model, without pretty print
     */
    private function encode(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function format(mixed $value): string
    {
        if (is_object($value)) {
            $class = (new \ReflectionClass($value))->getShortName();
            $properties = get_object_vars($value);

            return count($properties) > 0 ? sprintf('%s %s', $class, json_encode($properties, JSON_UNESCAPED_SLASHES)) : $class;
        }

        return match (true) {
            null === $value => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            is_string($value) => str_contains($value, "\n") ? trim($value) : $value,
            default => json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        };
    }
}
