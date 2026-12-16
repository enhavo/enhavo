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
use Enhavo\Bundle\FrameworkBundle\Tool\TypeToolbox;
use Enhavo\Component\Type\Factory;
use Enhavo\Component\Type\Registry;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Agent\Toolbox\ToolboxInterface;
use Symfony\AI\Platform\Result\ToolCall;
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

    /**
     * @return string[]
     */
    private function getToolNames(ToolboxInterface $toolbox): array
    {
        return array_map(fn ($tool) => $tool->getName(), $toolbox->getTools());
    }

    public function testGetToolbox()
    {
        $toolbox = $this->createManager([
            'greet' => ['type' => 'test', 'greeting' => 'Hi', 'description' => 'Greets someone'],
        ])->getToolbox();

        $this->assertInstanceOf(TypeToolbox::class, $toolbox);

        $tools = $toolbox->getTools();
        $this->assertEquals('greet', $tools[0]->getName());
        $this->assertEquals('Greets someone', $tools[0]->getDescription());
        $this->assertEquals(['name'], $tools[0]->getParameters()['required']);

        $result = $toolbox->execute(new ToolCall('call_1', 'greet', ['name' => 'Peter']));
        $this->assertEquals('Hi Peter', $result->getResult()['message']);
    }

    public function testAllowedTools()
    {
        $manager = $this->createManager([
            'greet' => ['type' => 'test'],
            'welcome' => ['type' => 'test'],
            'other' => ['type' => 'test'],
        ]);

        $this->assertEquals(['welcome', 'greet'], $this->getToolNames($manager->getToolbox(null, ['welcome', 'greet'])));
        $this->assertEquals([], $this->getToolNames($manager->getToolbox(null, [])));
    }

    public function testAllowedToolsAreStillFiltered()
    {
        $manager = $this->createManager([
            'greet' => ['type' => 'test'],
            'disabled' => ['type' => 'test', 'enabled' => false],
            'admin' => ['type' => 'test', 'groups' => ['admin']],
        ]);

        $this->assertEquals(['greet'], $this->getToolNames($manager->getToolbox('chat', ['greet', 'disabled', 'admin'])));
    }

    public function testUnknownAllowedTool()
    {
        $manager = $this->createManager(['greet' => ['type' => 'test']]);

        $this->expectException(\InvalidArgumentException::class);

        $manager->getToolbox(null, ['other']);
    }

    public function testFiltersEnabledAndPermission()
    {
        $manager = $this->createManager([
            'open' => ['type' => 'test'],
            'disabled' => ['type' => 'test', 'enabled' => false],
            'admin' => ['type' => 'test', 'permission' => 'ROLE_ADMIN'],
            'editor' => ['type' => 'test', 'permission' => 'ROLE_EDITOR'],
        ], ['ROLE_EDITOR']);

        $this->assertEquals(['open', 'editor'], $this->getToolNames($manager->getToolbox()));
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

        $this->assertEquals($expected, $this->getToolNames($manager->getToolbox($requested)));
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
}
