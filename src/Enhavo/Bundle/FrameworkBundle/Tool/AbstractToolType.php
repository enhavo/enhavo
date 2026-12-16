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
use Enhavo\Bundle\FrameworkBundle\Tool\Type\BaseToolType;
use Enhavo\Component\Type\AbstractType;

abstract class AbstractToolType extends AbstractType implements ToolTypeInterface
{
    public function execute($options, array $arguments, Data $data, Context $context): void
    {
    }

    public function describe($options, ToolDefinition $definition): void
    {
    }

    public function getGroups($options): string|array|bool|null
    {
        return $this->parent->getGroups($options);
    }

    public function getPermission($options): mixed
    {
        return $this->parent->getPermission($options);
    }

    public function isEnabled($options): bool
    {
        return $this->parent->isEnabled($options);
    }

    public static function getParentType(): ?string
    {
        return BaseToolType::class;
    }
}
