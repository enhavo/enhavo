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
use Enhavo\Component\Type\AbstractTypeExtension;

abstract class AbstractToolTypeExtension extends AbstractTypeExtension implements ToolTypeExtensionInterface
{
    public function execute($options, array $arguments, Data $data, Context $context): void
    {
    }

    public function describe($options, ToolDefinition $definition): void
    {
    }
}
