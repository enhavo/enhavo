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
use Enhavo\Bundle\FrameworkBundle\Tool\ToolManager;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Creates Symfony AI toolboxes from the tools of enhavo_framework.tools
 */
class ToolboxFactory
{
    public function __construct(
        private readonly ToolManager $toolManager,
        private readonly LoggerInterface $logger = new NullLogger(),
        private readonly ?EventDispatcherInterface $eventDispatcher = null,
    ) {
    }

    /**
     * Returns a toolbox with the tools that are enabled, match the groups and are granted to the current user,
     * see ToolManager::getTools()
     *
     * @param string|string[]|bool|null $groups
     * @param string[]|null             $tools  names of the allowed tools, null for all configured tools
     *
     * @throws \InvalidArgumentException if a name in $tools is not configured
     */
    public function getToolbox(string|array|bool|null $groups = null, ?array $tools = null): TypeToolbox
    {
        return $this->createToolbox($this->toolManager->getTools($groups, $tools));
    }

    /**
     * Returns a toolbox with exactly the given tools, without checking groups, enabled or permission
     *
     * @param Tool[] $tools indexed by name
     */
    public function createToolbox(array $tools): TypeToolbox
    {
        return new TypeToolbox($tools, $this->logger, $this->eventDispatcher);
    }
}
