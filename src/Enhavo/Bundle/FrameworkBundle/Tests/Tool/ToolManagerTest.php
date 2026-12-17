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
use Enhavo\Bundle\FrameworkBundle\Tool\ToolDefinition;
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
    private bool $lazy = false;
    private ?\Closure $describe = null;

    /**
     * @param string[] $grantedPermissions
     */
    private function createManager(array $config, array $grantedPermissions = []): ToolManager
    {
        $container = new Container();
        $container->set(BaseToolType::class, new BaseToolType());
        $type = new TestToolType();
        $type->lazySchema = $this->lazy;
        $type->describe = $this->describe;
        $container->set(TestToolType::class, $type);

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

    public function testWithoutLazySchemaNoSchemaTool()
    {
        $toolbox = $this->createManager(['greet' => ['type' => 'test']])->getToolbox();

        $this->assertEquals(['greet'], $this->getToolNames($toolbox));
        $this->assertEquals(['type' => 'string'], ((array) $toolbox->getTools()[0]->getParameters()['properties'])['name']);
    }

    public function testLazySchema()
    {
        $this->lazy = true;
        $toolbox = $this->createManager([
            'greet' => ['type' => 'test', 'description' => 'Greets someone'],
        ])->getToolbox();

        $this->assertEquals(['greet', TypeToolbox::SCHEMA_TOOL], $this->getToolNames($toolbox));

        [$greet, $schemaTool] = $toolbox->getTools();
        $this->assertStringStartsWith('Greets someone The parameters are only summarized here: call tool_schema with name "greet"', $greet->getDescription());
        $this->assertEquals(['greet'], $schemaTool->getParameters()['properties']['name']['enum']);

        // the schema comes with the second call, the tool itself works with the full arguments
        $schema = json_decode($toolbox->execute(new ToolCall('call_1', TypeToolbox::SCHEMA_TOOL, ['name' => 'greet']))->getResult(), true);
        $this->assertEquals(['name'], $schema['required']);
        $this->assertEquals('Hello Peter', $toolbox->execute(new ToolCall('call_2', 'greet', ['name' => 'Peter']))->getResult()['message']);
    }

    public function testSchemaToolResult()
    {
        $this->lazy = true;
        $toolbox = $this->createManager(['greet' => ['type' => 'test']])->getToolbox();

        $result = $toolbox->execute(new ToolCall('call_1', TypeToolbox::SCHEMA_TOOL, ['name' => 'greet']))->getResult();
        $this->assertIsString($result, 'A string, so Symfony AI does not serialize it again');

        $unknown = $toolbox->execute(new ToolCall('call_2', TypeToolbox::SCHEMA_TOOL, ['name' => 'other']))->getResult();
        $this->assertEquals('Unknown tool "other", use one of: greet', $unknown);
    }

    public function testSchemaToolNameIsReserved()
    {
        $manager = $this->createManager([TypeToolbox::SCHEMA_TOOL => ['type' => 'test']]);

        $this->expectException(\LogicException::class);

        $manager->getToolbox();
    }

    public function testLazyParameters()
    {
        $this->lazy = true;
        $this->describe = function (ToolDefinition $definition) {
            $definition->addParameter('id', ['type' => 'integer', 'description' => 'Id of the page']);
            $definition->addParameter('data', ['type' => 'object', 'description' => 'Form values', 'properties' => ['content' => ['$ref' => '#/$defs/Block']]]);
            $definition->addParameter('note', ['type' => 'string'], false);
            $definition->definitions['Block'] = ['type' => 'object'];
        };

        $toolbox = $this->createManager(['page_update' => ['type' => 'test']])->getToolbox();

        $this->assertEquals([
            'type' => 'object',
            'properties' => [
                'name' => ['type' => 'string'],
                'id' => ['type' => 'integer', 'description' => 'Id of the page'],
                'data' => ['type' => 'object', 'description' => 'Form values'],
                'note' => ['type' => 'string'],
            ],
            'required' => ['name', 'id', 'data'],
        ], json_decode(json_encode($toolbox->getTools()[0]->getParameters()), true));
    }

    public function testLazyDescription()
    {
        $this->lazy = true;
        $manager = $this->createManager([
            'page_create' => ['type' => 'test', 'description' => "Creates a page.\n"],
            'page_delete' => ['type' => 'test'],
        ]);

        [$create, $delete] = $manager->getToolbox()->getTools();
        $this->assertEquals('Creates a page. The parameters are only summarized here: call tool_schema with name "page_create" for the full JSON schema before calling this tool.', $create->getDescription());
        $this->assertStringStartsWith('page_delete The parameters', $delete->getDescription(), 'Falls back to the name');
    }

    public function testGetToolAndCreateToolbox()
    {
        $manager = $this->createManager([
            'greet' => ['type' => 'test', 'permission' => 'ROLE_ADMIN'],
            'welcome' => ['type' => 'test', 'enabled' => false],
        ]);

        $this->assertEquals([], $this->getToolNames($manager->getToolbox(true)));

        $greet = $manager->getTool('greet');
        $this->assertEquals('ROLE_ADMIN', $greet->getPermission());
        $this->assertSame($greet, $manager->getTool('greet'), 'A tool is created once');
        $this->assertFalse($manager->getTool('welcome')->isEnabled());

        $toolbox = $manager->createToolbox(['greet' => $greet, 'welcome' => $manager->getTool('welcome')]);
        $this->assertEquals(['greet', 'welcome'], $this->getToolNames($toolbox));
    }

    public function testGetUnknownTool()
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->createManager(['greet' => ['type' => 'test']])->getTool('other');
    }
}
