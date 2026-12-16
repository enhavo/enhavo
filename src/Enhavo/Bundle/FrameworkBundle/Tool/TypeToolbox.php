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
    /** @var ToolMetadata[]|null */
    private ?array $metadata = null;

    /**
     * @param Tool[] $tools indexed by name
     */
    public function __construct(
        private readonly array $tools,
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
        /* @var Tool $tool */
        return $tool->execute($arguments);
    }
}
