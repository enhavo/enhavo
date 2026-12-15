<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\AiBundle\Tests\Manager;

use Enhavo\Bundle\AiBundle\Manager\AiManager;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Agent\AgentInterface;
use Symfony\Component\DependencyInjection\ServiceLocator;

class AiManagerTest extends TestCase
{
    public function testGetAgentIsLazy(): void
    {
        $agent = $this->createMock(AgentInterface::class);
        $created = false;

        $manager = new AiManager(new ServiceLocator([
            'default' => function () use ($agent, &$created) {
                $created = true;

                return $agent;
            },
        ]));

        $this->assertFalse($created);
        $this->assertSame($agent, $manager->getAgent('default'));
        $this->assertTrue($created);
    }

    public function testHasAgent(): void
    {
        $created = false;
        $manager = new AiManager(new ServiceLocator([
            'default' => function () use (&$created) {
                $created = true;

                return $this->createMock(AgentInterface::class);
            },
        ]));

        $this->assertTrue($manager->hasAgent('default'));
        $this->assertFalse($manager->hasAgent('unknown'));
        $this->assertFalse($created);
    }

    public function testGetUnknownAgent(): void
    {
        $manager = new AiManager(new ServiceLocator([]));

        $this->expectException(\InvalidArgumentException::class);
        $manager->getAgent('unknown');
    }

    public function testHasToolbox(): void
    {
        $created = false;
        $manager = new AiManager(new ServiceLocator([]), new ServiceLocator([
            'default' => function () use (&$created) {
                $created = true;

                return new \stdClass();
            },
        ]));

        $this->assertTrue($manager->hasToolbox('default'));
        $this->assertFalse($manager->hasToolbox('other'));
        $this->assertFalse($created);
        $this->assertFalse((new AiManager(new ServiceLocator([])))->hasToolbox('default'));
    }
}
