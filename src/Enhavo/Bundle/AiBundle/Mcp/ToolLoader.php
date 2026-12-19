<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\AiBundle\Mcp;

use Enhavo\Bundle\AiBundle\Tool\TypeToolbox;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolManager;
use Mcp\Capability\Registry\Loader\LoaderInterface;
use Mcp\Capability\RegistryInterface;
use Mcp\Schema\Tool as McpTool;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\AI\Agent\Toolbox\FaultTolerantToolbox;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Registers the enhavo tools in the MCP server. It runs while the request is handled, after the client is
 * authenticated, so only the tools granted to that user are registered.
 */
class ToolLoader implements LoaderInterface
{
    /**
     * @param string|string[]|bool|null $toolGroups group or groups to select, true for every group
     * @param string[]|null             $tools      names of the allowed tools, null for all
     */
    public function __construct(
        private readonly ToolManager $toolManager,
        private readonly string|array|bool|null $toolGroups = null,
        private readonly ?array $tools = null,
        private readonly LoggerInterface $logger = new NullLogger(),
        private readonly ?EventDispatcherInterface $eventDispatcher = null,
    ) {
    }

    public function load(RegistryInterface $registry): void
    {
        // a failing tool is reported as tool result
        $toolbox = new FaultTolerantToolbox(new TypeToolbox($this->toolManager->getTools($this->toolGroups, $this->tools), $this->logger, $this->eventDispatcher));
        $handler = new ToolHandler($toolbox);

        foreach ($toolbox->getTools() as $metadata) {
            $registry->registerTool(
                new McpTool(
                    name: $metadata->getName(),
                    title: null,
                    inputSchema: $metadata->getParameters() ?? ['type' => 'object'],
                    description: $metadata->getDescription(),
                    annotations: null,
                ),
                [$handler, 'handle'],
            );
        }
    }
}
