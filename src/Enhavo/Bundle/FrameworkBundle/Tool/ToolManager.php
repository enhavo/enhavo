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
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * Creates the configured tools of enhavo_framework.tools
 */
class ToolManager
{
    /** @var Tool[] */
    private array $tools = [];

    public function __construct(
        private readonly array $config,
        private readonly FactoryInterface $factory,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
    ) {
    }

    /**
     * Returns the tools that are enabled, match the groups and are granted to the current user.
     *
     * @param string|string[]|bool|null $groups Group(s) to select, true for every group. Tools with groups true are
     *                                          in every group, tools with groups null only when null is selected.
     * @param string[]|null             $tools  Names of the allowed tools, null for all configured tools
     *
     * @throws \InvalidArgumentException if a name in $tools is not configured
     *
     * @return Tool[] indexed by name
     */
    public function getTools(string|array|bool|null $groups = null, ?array $tools = null): array
    {
        $selected = [];
        foreach ($tools ?? array_keys($this->config) as $name) {
            $tool = $this->getTool($name);
            if ($this->isGroupSelected($tool->getGroups(), $groups) && $this->isAvailable($tool)) {
                $selected[$name] = $tool;
            }
        }

        return $selected;
    }

    /**
     * Returns a configured tool, whether it is enabled and granted or not
     *
     * @throws \InvalidArgumentException if the tool is not configured
     */
    public function getTool(string $name): Tool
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
