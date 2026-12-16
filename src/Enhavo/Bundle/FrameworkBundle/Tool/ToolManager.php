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
            $tool = $this->createTool($name);
            if ($this->isGroupSelected($tool->getGroups(), $groups) && $this->isAvailable($tool)) {
                $selected[$name] = $tool;
            }
        }

        return new TypeToolbox($selected, $this->logger, $this->eventDispatcher);
    }

    private function createTool(string $name): Tool
    {
        if (!isset($this->config[$name])) {
            throw new \InvalidArgumentException(sprintf('Tool "%s" does not exist. Configured tools: "%s"', $name, implode('", "', array_keys($this->config))));
        }

        return $this->tools[$name] ??= $this->factory->create($this->config[$name], $name);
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
