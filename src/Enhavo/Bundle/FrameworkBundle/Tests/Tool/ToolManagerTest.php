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

use Enhavo\Bundle\FrameworkBundle\Tool\Tool;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolManager;
use Enhavo\Bundle\FrameworkBundle\Tool\Type\BaseToolType;
use Enhavo\Component\Type\Factory;
use Enhavo\Component\Type\Registry;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class ToolManagerTest extends TestCase
{
    /**
     * @param string[] $grantedPermissions
     */
    private function createManager(array $config, array $grantedPermissions = []): ToolManager
    {
        $container = new Container();
        $container->set(BaseToolType::class, new BaseToolType());
        $container->set(TestToolType::class, new TestToolType());

        $registry = new Registry('Tool');
        $registry->setContainer($container);
        $registry->register(BaseToolType::class, BaseToolType::class);
        $registry->register(TestToolType::class, TestToolType::class);

        $authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authorizationChecker->method('isGranted')->willReturnCallback(fn ($permission) => in_array($permission, $grantedPermissions, true));

        return new ToolManager($config, new Factory(Tool::class, $registry), $authorizationChecker);
    }

    public function testGetTools()
    {
        $tools = $this->createManager([
            'greet' => ['type' => 'test', 'greeting' => 'Hi', 'description' => 'Greets someone'],
        ])->getTools();

        $this->assertEquals(['greet'], array_keys($tools));
        $this->assertInstanceOf(Tool::class, $tools['greet']);
        $this->assertEquals('Greets someone', $tools['greet']->getDefinition()->description);
        $this->assertEquals('Hi Peter', $tools['greet']->execute(['name' => 'Peter'])['message']);
    }

    public function testAllowedTools()
    {
        $manager = $this->createManager([
            'greet' => ['type' => 'test'],
            'welcome' => ['type' => 'test'],
            'other' => ['type' => 'test'],
        ]);

        $this->assertEquals(['welcome', 'greet'], array_keys($manager->getTools(null, ['welcome', 'greet'])));
        $this->assertEquals([], array_keys($manager->getTools(null, [])));
    }

    public function testAllowedToolsAreStillFiltered()
    {
        $manager = $this->createManager([
            'greet' => ['type' => 'test'],
            'disabled' => ['type' => 'test', 'enabled' => false],
            'admin' => ['type' => 'test', 'groups' => ['admin']],
        ]);

        $this->assertEquals(['greet'], array_keys($manager->getTools('chat', ['greet', 'disabled', 'admin'])));
    }

    public function testUnknownAllowedTool()
    {
        $manager = $this->createManager(['greet' => ['type' => 'test']]);

        $this->expectException(\InvalidArgumentException::class);

        $manager->getTools(null, ['other']);
    }

    public function testFiltersEnabledAndPermission()
    {
        $manager = $this->createManager([
            'open' => ['type' => 'test'],
            'disabled' => ['type' => 'test', 'enabled' => false],
            'admin' => ['type' => 'test', 'permission' => 'ROLE_ADMIN'],
            'editor' => ['type' => 'test', 'permission' => 'ROLE_EDITOR'],
        ], ['ROLE_EDITOR']);

        $this->assertEquals(['open', 'editor'], array_keys($manager->getTools()));
    }

    /**
     * @dataProvider groupProvider
     */
    public function testGroups(string|array|bool|null $requested, array $expected)
    {
        $manager = $this->createManager([
            'everywhere' => ['type' => 'test'],                         // groups true by default
            'admin' => ['type' => 'test', 'groups' => ['admin']],
            'chat' => ['type' => 'test', 'groups' => 'chat'],
            'none' => ['type' => 'test', 'groups' => null],
        ]);

        $this->assertEquals($expected, array_keys($manager->getTools($requested)));
    }

    public static function groupProvider(): array
    {
        return [
            'null selects tools without groups' => [null, ['everywhere', 'none']],
            'one group' => ['admin', ['everywhere', 'admin']],
            'several groups' => [['admin', 'chat'], ['everywhere', 'admin', 'chat']],
            'unknown group' => ['other', ['everywhere']],
            'true selects all' => [true, ['everywhere', 'admin', 'chat', 'none']],
        ];
    }

    public function testGetTool()
    {
        $manager = $this->createManager([
            'greet' => ['type' => 'test', 'permission' => 'ROLE_ADMIN'],
            'welcome' => ['type' => 'test', 'enabled' => false],
        ]);

        $this->assertEquals([], array_keys($manager->getTools(true)));

        $greet = $manager->getTool('greet');
        $this->assertEquals('ROLE_ADMIN', $greet->getPermission());
        $this->assertSame($greet, $manager->getTool('greet'), 'A tool is created once');
        $this->assertFalse($manager->getTool('welcome')->isEnabled());
    }

    public function testGetUnknownTool()
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->createManager(['greet' => ['type' => 'test']])->getTool('other');
    }
}
