<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\FrameworkBundle\Tool;

use Enhavo\Component\Type\FactoryInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\AI\Agent\Toolbox\ToolboxInterface;
use Symfony\AI\Platform\Tool\ExecutionReference;
use Symfony\AI\Platform\Tool\Tool as ToolMetadata;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Creates Symfony AI toolboxes from configuration
 */
class ToolManager
{
    /** @var Tool[] */
    private array $tools = [];

    public function __construct(
        private readonly array $config,
        private readonly FactoryInterface $factory,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly LoggerInterface $logger = new NullLogger(),
        private readonly ?EventDispatcherInterface $eventDispatcher = null,
    ) {
    }

    /**
     * Returns a toolbox with the tools that are enabled, match the groups and are granted to the current user.
     *
     * @param string|string[]|bool|null $groups Group(s) to select, true for every group. Tools with groups true are
     *                                          in every group, tools with groups null only when null is selected.
     * @param string[]|null             $tools  Names of the allowed tools, null for all configured tools
     *
     * @throws \InvalidArgumentException if a name in $tools is not configured
     */
    public function getToolbox(string|array|bool|null $groups = null, ?array $tools = null): ToolboxInterface
    {
        $selected = [];
        foreach ($tools ?? array_keys($this->config) as $name) {
            $tool = $this->getTool($name);
            if ($this->isGroupSelected($tool->getGroups(), $groups) && $this->isAvailable($tool)) {
                $selected[$name] = $tool;
            }
        }

        return $this->createToolbox($selected);
    }

    /**
     * Returns a toolbox with exactly the given tools, without checking groups, enabled or permission
     *
     * @param Tool[] $tools indexed by name
     */
    public function createToolbox(array $tools): TypeToolbox
    {
        return new TypeToolbox($tools, $this->createMetadata($tools), $this->logger, $this->eventDispatcher);
    }

    /**
     * Returns a configured tool, whether it is enabled and granted or not
     *
     * @throws \InvalidArgumentException if the tool is not configured
     */
    public function getTool(string $name): Tool
    {
        if (TypeToolbox::SCHEMA_TOOL === $name) {
            throw new \LogicException(sprintf('The tool name "%s" is reserved for the schema of tools with a lazy schema.', $name));
        }

        if (!isset($this->config[$name])) {
            throw new \InvalidArgumentException(sprintf('Tool "%s" does not exist. Configured tools: "%s"', $name, implode('", "', array_keys($this->config))));
        }

        return $this->tools[$name] ??= $this->factory->create($this->config[$name], $name);
    }

    /**
     * What the agent sees with every request. A tool with a lazy schema only gets its lazy parameters and the
     * note to fetch the full schema with the schema tool, which is only added if such a tool is selected.
     *
     * @param Tool[] $tools
     *
     * @return ToolMetadata[]
     */
    private function createMetadata(array $tools): array
    {
        $metadata = [];
        $lazyTools = [];

        foreach ($tools as $name => $tool) {
            $definition = $tool->getDefinition();
            $description = trim($definition->description ?? $name);

            if ($definition->lazySchema) {
                $lazyTools[] = $name;
                $metadata[] = new ToolMetadata(
                    new ExecutionReference(Tool::class, 'execute'),
                    $name,
                    $this->getLazyDescription($definition),
                    $this->getLazyParameters($definition),
                );
            } else {
                $metadata[] = new ToolMetadata(new ExecutionReference(Tool::class, 'execute'), $name, $description, $definition->getParameters());
            }
        }

        if (count($lazyTools) > 0) {
            $metadata[] = new ToolMetadata(
                new ExecutionReference(TypeToolbox::class, 'getToolSchema'),
                TypeToolbox::SCHEMA_TOOL,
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
            TypeToolbox::SCHEMA_TOOL,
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

    private function isAvailable(Tool $tool): bool
    {
        if (!$tool->isEnabled()) {
            return false;
        }

        $permission = $tool->getPermission();

        return null === $permission || $this->authorizationChecker->isGranted($permission);
    }

    private function isGroupSelected(string|array|bool|null $toolGroups, string|array|bool|null $groups): bool
    {
        if (true === $groups || true === $toolGroups) {
            return true;
        }

        if (null === $toolGroups && null === $groups) {
            return true;
        }

        $toolGroups = is_string($toolGroups) ? [$toolGroups] : (is_array($toolGroups) ? $toolGroups : []);
        $groups = is_string($groups) ? [$groups] : (is_array($groups) ? $groups : []);

        return count(array_intersect($toolGroups, $groups)) > 0;
    }
}
