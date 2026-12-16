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

use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Component\Type\TypeInterface;

interface ToolTypeInterface extends TypeInterface
{
    /**
     * Executes the tool with the arguments of the caller and writes the result into $data
     */
    public function execute($options, array $arguments, Data $data, Context $context): void;

    /**
     * Describes the tool, its description and parameters, for the caller
     */
    public function describe($options, ToolDefinition $definition): void;

    /**
     * Groups the tool belongs to: a group name, a list of names, true for every group or null for none
     */
    public function getGroups($options): string|array|bool|null;

    /**
     * Permission (attribute for the authorization checker) a user needs to use the tool, null if none is needed
     */
    public function getPermission($options): mixed;

    public function isEnabled($options): bool;
}
