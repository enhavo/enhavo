<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\AiBundle\Tool;

use Enhavo\Bundle\FrameworkBundle\Tool\Tool;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolDefinition;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\AI\Agent\Toolbox\AbstractToolbox;
use Symfony\AI\Agent\Toolbox\Exception\ToolNotFoundException;
use Symfony\AI\Platform\Result\ToolCall;
use Symfony\AI\Platform\Tool\ExecutionReference;
use Symfony\AI\Platform\Tool\Tool as ToolMetadata;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Symfony AI toolbox of configured tools of enhavo_framework.tools.
 *
 * A tool with a lazy schema only gets its lazy parameters and the note to fetch the full schema with the schema
 * tool, which is only added if such a tool is in the toolbox.
 */
class TypeToolbox extends AbstractToolbox
{
    /** Name of the tool that returns the full schema of a tool with a lazy schema */
    public const string SCHEMA_TOOL = 'tool_schema';

    /** @var ToolMetadata[]|null */
    private ?array $metadata = null;

    /**
     * @param Tool[] $tools indexed by name
     *
     * @throws \LogicException if a tool uses the reserved name of the schema tool
     */
    public function __construct(
        private readonly array $tools,
        LoggerInterface $logger = new NullLogger(),
        ?EventDispatcherInterface $eventDispatcher = null,
    ) {
        if (isset($this->tools[self::SCHEMA_TOOL])) {
            throw new \LogicException(sprintf('The tool name "%s" is reserved for the schema of tools with a lazy schema.', self::SCHEMA_TOOL));
        }

        parent::__construct($logger, $eventDispatcher);
    }

    /**
     * What the agent sees with every request
     */
    public function getTools(): array
    {
        return $this->metadata ??= $this->createMetadata();
    }

    protected function getExecutable(ToolMetadata $metadata): object
    {
        if (self::SCHEMA_TOOL === $metadata->getName()) {
            return $this;
        }

        return $this->tools[$metadata->getName()] ?? throw ToolNotFoundException::notFoundForReference($metadata->getReference());
    }

    /**
     * The parameters are dynamic, so the arguments are passed on as they are; the types validate them
     */
    protected function resolveArguments(object $tool, ToolMetadata $metadata, ToolCall $toolCall): array
    {
        return $toolCall->getArguments();
    }

    protected function invoke(object $tool, ToolMetadata $metadata, array $arguments): mixed
    {
        if ($tool === $this) {
            return $this->getToolSchema($arguments['name'] ?? null);
        }

        /* @var Tool $tool */
        return $tool->execute($arguments);
    }

    /**
     * @return ToolMetadata[]
     */
    private function createMetadata(): array
    {
        $metadata = [];
        $lazyTools = [];

        foreach ($this->tools as $name => $tool) {
            $definition = $tool->getDefinition();

            if ($definition->lazySchema) {
                $lazyTools[] = $name;
                $metadata[] = new ToolMetadata(
                    new ExecutionReference(Tool::class, 'execute'),
                    $name,
                    $this->getLazyDescription($definition),
                    $this->getLazyParameters($definition),
                );
            } else {
                $metadata[] = new ToolMetadata(
                    new ExecutionReference(Tool::class, 'execute'),
                    $name,
                    trim($definition->description ?? $name),
                    $definition->getParameters(),
                );
            }
        }

        if (count($lazyTools) > 0) {
            $metadata[] = new ToolMetadata(
                new ExecutionReference(self::class, 'getToolSchema'),
                self::SCHEMA_TOOL,
                'Returns the full JSON schema of the parameters of a tool whose parameters are only summarized.',
                [
                    'type' => 'object',
                    'properties' => [
                        'name' => ['type' => 'string', 'enum' => $lazyTools, 'description' => 'Name of the tool'],
                    ],
                    'required' => ['name'],
                ],
            );
        }

        return $metadata;
    }

    /**
     * The description the agent gets for a tool with a lazy schema: the description plus the note to fetch the full schema
     */
    private function getLazyDescription(ToolDefinition $definition): string
    {
        return sprintf(
            '%s The parameters are only summarized here: call %s with name "%s" for the full JSON schema before calling this tool.',
            trim($definition->description ?? $definition->name),
            self::SCHEMA_TOOL,
            $definition->name,
        );
    }

    /**
     * The parameters the agent gets for a tool with a lazy schema: only the name, type and description of each
     * parameter, without nested schemas and shared definitions
     */
    private function getLazyParameters(ToolDefinition $definition): array
    {
        $properties = [];
        foreach ($definition->properties as $name => $schema) {
            $properties[$name] = array_intersect_key($schema, ['type' => true, 'description' => true]);
        }

        $parameters = [
            'type' => 'object',
            'properties' => (object) $properties,
        ];

        if (count($definition->required) > 0) {
            $parameters['required'] = $definition->required;
        }

        return $parameters;
    }

    /**
     * The full JSON schema of a tool, as string: an array would be serialized by Symfony AI and lose the "{}"
     */
    private function getToolSchema(mixed $name): string
    {
        if (!is_string($name) || !isset($this->tools[$name])) {
            return sprintf('Unknown tool "%s", use one of: %s', is_scalar($name) ? $name : '', implode(', ', array_keys($this->tools)));
        }

        return json_encode($this->tools[$name]->getDefinition()->getParameters(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
