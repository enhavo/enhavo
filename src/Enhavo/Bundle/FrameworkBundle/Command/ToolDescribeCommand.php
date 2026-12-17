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

use Enhavo\Bundle\FrameworkBundle\Tool\ToolManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Completion\CompletionInput;
use Symfony\Component\Console\Completion\CompletionSuggestions;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Shows a tool of enhavo_framework.tools with its definition, type and options.
 * Groups, permission and enabled are shown but not applied, so every configured tool can be described.
 * Without a key, all configured tools are listed with their groups, permission and enabled.
 */
#[AsCommand(
    name: 'enhavo:tool:describe',
    description: 'List the configured tools, or show the definition, type and options of one',
)]
class ToolDescribeCommand extends Command
{
    public function __construct(
        private readonly array $config,
        private readonly ToolManager $toolManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('key', InputArgument::OPTIONAL, 'Key of the tool in enhavo_framework.tools, omit to list all tools');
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

        if (null === $key) {
            return $this->list($io);
        }

        if (!isset($this->config[$key])) {
            $io->error(sprintf('Tool "%s" does not exist.', $key));
            $io->listing(array_keys($this->config) ?: ['(no tools configured)']);

            return Command::FAILURE;
        }

        $tool = $this->toolManager->getTool($key);
        $definition = $tool->getDefinition();
        $type = $tool->getType();

        $description = null !== $definition->description ? trim($definition->description) : null;
        $parameters = $definition->getParameters();

        $io->title(sprintf('Tool "%s"', $key));
        $io->definitionList(
            ['Name' => $definition->name],
            ['Description' => $description ?? '-'],
            ['Type' => sprintf('%s (%s)', $type::getName() ?? '-', $type::class)],
            ['Groups' => $this->format($tool->getGroups())],
            ['Permission' => $this->format($tool->getPermission())],
            ['Enabled' => $this->format($tool->isEnabled())],
            ['Lazy schema' => $definition->lazySchema ? 'yes' : 'no'],
        );

        $io->section('Size (characters)');
        $io->table(['Part', 'Characters'], [
            ['Description', mb_strlen($description ?? '')],
            ['Parameters', mb_strlen($this->encode($parameters))],
        ]);

        $io->section('Options');
        $io->table(['Option', 'Value'], array_map(
            fn ($option, $value) => [$option, $this->format($value)],
            array_keys($tool->getOptions()),
            $tool->getOptions(),
        ));

        $io->section('Parameters (JSON schema)');
        $output->writeln(json_encode($parameters, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return Command::SUCCESS;
    }

    private function list(SymfonyStyle $io): int
    {
        $io->title('Tools');

        if (0 === count($this->config)) {
            $io->text('(no tools configured)');

            return Command::SUCCESS;
        }

        $rows = [];
        foreach ($this->config as $key => $config) {
            $tool = $this->toolManager->getTool($key);
            $rows[] = [
                $key,
                $this->format($tool->getGroups()),
                $this->format($tool->getPermission()),
                $this->format($tool->isEnabled()),
            ];
        }

        $io->table(['Key', 'Groups', 'Permission', 'Enabled'], $rows);

        return Command::SUCCESS;
    }

    /**
     * JSON without pretty print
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
