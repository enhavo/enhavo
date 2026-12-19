<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\AiBundle\Tests\Tool;

use Enhavo\Bundle\AiBundle\Tool\Type\SymfonyToolType;
use Enhavo\Bundle\FrameworkBundle\Tests\Tool\TestToolType;
use Enhavo\Bundle\FrameworkBundle\Tool\Tool;
use Enhavo\Bundle\FrameworkBundle\Tool\Type\BaseToolType;
use Enhavo\Component\Type\Factory;
use Enhavo\Component\Type\Registry;
use Symfony\Component\DependencyInjection\Container;

/**
 * Factory of enhavo tools with the base, test and symfony tool type
 */
trait ToolFactoryTrait
{
    private function createToolFactory(SymfonyToolType $symfonyType = new SymfonyToolType()): Factory
    {
        $container = new Container();
        $container->set(BaseToolType::class, new BaseToolType());
        $container->set(TestToolType::class, new TestToolType());
        $container->set(SymfonyToolType::class, $symfonyType);

        $registry = new Registry('Tool');
        $registry->setContainer($container);
        $registry->register(BaseToolType::class, BaseToolType::class);
        $registry->register(TestToolType::class, TestToolType::class);
        $registry->register(SymfonyToolType::class, SymfonyToolType::class);

        return new Factory(Tool::class, $registry);
    }
}
