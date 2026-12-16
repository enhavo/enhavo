<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\FrameworkBundle\Tests\Tool;

use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\FrameworkBundle\Tool\AbstractToolTypeExtension;
use Enhavo\Bundle\FrameworkBundle\Tool\Context;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolDefinition;

class TestToolTypeExtension extends AbstractToolTypeExtension
{
    public function execute($options, array $arguments, Data $data, Context $context): void
    {
        $data->set('order', array_merge($data->get('order', []), ['extension']));
        $data->set('context_name', $context->get('name'));
    }

    public function describe($options, ToolDefinition $definition): void
    {
        $definition->addParameter('loud', ['type' => 'boolean'], false);
    }

    public static function getExtendedTypes(): array
    {
        return [TestToolType::class];
    }
}
