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

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\AI\Agent\Toolbox\AbstractToolbox;
use Symfony\AI\Agent\Toolbox\Exception\ToolNotFoundException;
use Symfony\AI\Platform\Result\ToolCall;
use Symfony\AI\Platform\Tool\ExecutionReference;
use Symfony\AI\Platform\Tool\Tool as ToolMetadata;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Symfony AI toolbox of configured tool types.
 */
class TypeToolbox extends AbstractToolbox
{
    /** Name of the tool that returns the full schema of a tool with a lazy schema */
    public const string SCHEMA_TOOL = 'tool_schema';

    /**
     * @param Tool[]              $tools    indexed by name
     * @param ToolMetadata[]|null $metadata what the agent sees, prepared by the ToolManager (lazy parameters for
     *                                      lazy schemas, the schema tool); null for the full parameters of every tool
     */
    public function __construct(
        private readonly array $tools,
        private ?array $metadata = null,
        LoggerInterface $logger = new NullLogger(),
        ?EventDispatcherInterface $eventDispatcher = null,
    ) {
        parent::__construct($logger, $eventDispatcher);
    }

    public function getTools(): array
    {
        if (null === $this->metadata) {
            $this->metadata = [];
            foreach ($this->tools as $name => $tool) {
                $definition = $tool->getDefinition();
                $this->metadata[] = new ToolMetadata(
                    new ExecutionReference(Tool::class, 'execute'),
                    $name,
                    $definition->description ?? $name,
                    $definition->getParameters(),
                );
            }
        }

        return $this->metadata;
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
