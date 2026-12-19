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

use Enhavo\Bundle\AiBundle\Tool\TypeToolbox;
use Enhavo\Bundle\FrameworkBundle\Tests\Tool\TestToolType;
use Enhavo\Bundle\FrameworkBundle\Tool\Tool;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolDefinition;
use Enhavo\Bundle\FrameworkBundle\Tool\Type\BaseToolType;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\AI\Agent\Toolbox\Event\ToolCallRequested;
use Symfony\AI\Agent\Toolbox\Event\ToolCallSucceeded;
use Symfony\AI\Agent\Toolbox\Exception\ToolExecutionException;
use Symfony\AI\Agent\Toolbox\Exception\ToolNotFoundException;
use Symfony\AI\Platform\Result\ToolCall;
use Symfony\Component\EventDispatcher\EventDispatcher;

class TypeToolboxTest extends TestCase
{
    private function createTool(string $name, array $options = [], ?TestToolType $type = null): Tool
    {
        $type ??= new TestToolType();
        $type->setParent($base = new BaseToolType());

        return new Tool($type, [$base], $options, $name);
    }

    private function createLazyTool(string $name, array $options = [], ?\Closure $describe = null): Tool
    {
        $type = new TestToolType();
        $type->lazySchema = true;
        $type->describe = $describe;

        return $this->createTool($name, $options, $type);
    }

    /**
     * @return string[]
     */
    private function getToolNames(TypeToolbox $toolbox): array
    {
        return array_map(fn ($tool) => $tool->getName(), $toolbox->getTools());
    }

    public function testGetTools()
    {
        $toolbox = new TypeToolbox([
            'greet' => $this->createTool('greet', ['description' => 'Greets someone']),
            'welcome' => $this->createTool('welcome'),
        ]);

        $tools = $toolbox->getTools();

        $this->assertCount(2, $tools);
        $this->assertSame($tools, $toolbox->getTools(), 'Metadata is built once');
        $this->assertEquals('greet', $tools[0]->getName());
        $this->assertEquals('Greets someone', $tools[0]->getDescription());
        $this->assertEquals('welcome', $tools[1]->getDescription(), 'Description falls back to the name');
        $this->assertEquals(['name'], $tools[0]->getParameters()['required']);
        $this->assertEquals(['type' => 'string'], ((array) $tools[0]->getParameters()['properties'])['name']);
    }

    public function testExecute()
    {
        $toolbox = new TypeToolbox([
            'greet' => $this->createTool('greet'),
            'welcome' => $this->createTool('welcome', ['greeting' => 'Welcome']),
        ]);

        $this->assertEquals('Welcome Peter', $toolbox->execute(new ToolCall('call_1', 'welcome', ['name' => 'Peter']))->getResult()['message']);
        $this->assertEquals('Hello Anna', $toolbox->execute(new ToolCall('call_2', 'greet', ['name' => 'Anna']))->getResult()['message']);
    }

    public function testUnknownTool()
    {
        $toolbox = new TypeToolbox(['greet' => $this->createTool('greet')]);

        $this->expectException(ToolNotFoundException::class);

        $toolbox->execute(new ToolCall('call_1', 'other', []));
    }

    public function testExecutionFailure()
    {
        $type = new TestToolType();
        $type->exception = new \RuntimeException('Database down');
        $toolbox = new TypeToolbox(['greet' => $this->createTool('greet', [], $type)]);

        try {
            $toolbox->execute(new ToolCall('call_1', 'greet', ['name' => 'Peter']));
            $this->fail('Expected a ToolExecutionException');
        } catch (ToolExecutionException $e) {
            $this->assertEquals('Database down', $e->getPrevious()->getMessage());
        }
    }

    public function testEvents()
    {
        $dispatcher = new EventDispatcher();
        $events = [];
        $dispatcher->addListener(ToolCallRequested::class, function (ToolCallRequested $event) use (&$events) {
            $events[] = 'requested';
        });
        $dispatcher->addListener(ToolCallSucceeded::class, function () use (&$events) {
            $events[] = 'succeeded';
        });

        $toolbox = new TypeToolbox(['greet' => $this->createTool('greet')], new NullLogger(), $dispatcher);
        $toolbox->execute(new ToolCall('call_1', 'greet', ['name' => 'Peter']));

        $this->assertEquals(['requested', 'succeeded'], $events);
    }

    public function testDeniedByEvent()
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(ToolCallRequested::class, fn (ToolCallRequested $event) => $event->deny('Not now'));

        $toolbox = new TypeToolbox(['greet' => $this->createTool('greet')], new NullLogger(), $dispatcher);
        $result = $toolbox->execute(new ToolCall('call_1', 'greet', ['name' => 'Peter']));

        $this->assertEquals('Not now', $result->getResult());
    }

    public function testWithoutLazySchemaNoSchemaTool()
    {
        $toolbox = new TypeToolbox(['greet' => $this->createTool('greet')]);

        $this->assertEquals(['greet'], $this->getToolNames($toolbox));

        $this->expectException(ToolNotFoundException::class);

        $toolbox->execute(new ToolCall('call_1', TypeToolbox::SCHEMA_TOOL, ['name' => 'greet']));
    }

    public function testLazySchema()
    {
        $toolbox = new TypeToolbox(['greet' => $this->createLazyTool('greet', ['description' => 'Greets someone'])]);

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
        $toolbox = new TypeToolbox(['greet' => $this->createLazyTool('greet')]);

        $result = $toolbox->execute(new ToolCall('call_1', TypeToolbox::SCHEMA_TOOL, ['name' => 'greet']))->getResult();
        $this->assertIsString($result, 'A string, so Symfony AI does not serialize it again');

        $unknown = $toolbox->execute(new ToolCall('call_2', TypeToolbox::SCHEMA_TOOL, ['name' => 'other']))->getResult();
        $this->assertEquals('Unknown tool "other", use one of: greet', $unknown);
    }

    public function testSchemaToolNameIsReserved()
    {
        $this->expectException(\LogicException::class);

        new TypeToolbox([TypeToolbox::SCHEMA_TOOL => $this->createTool(TypeToolbox::SCHEMA_TOOL)]);
    }

    public function testLazyParameters()
    {
        $toolbox = new TypeToolbox(['page_update' => $this->createLazyTool('page_update', [], function (ToolDefinition $definition) {
            $definition->addParameter('id', ['type' => 'integer', 'description' => 'Id of the page']);
            $definition->addParameter('data', ['type' => 'object', 'description' => 'Form values', 'properties' => ['content' => ['$ref' => '#/$defs/Block']]]);
            $definition->addParameter('note', ['type' => 'string'], false);
            $definition->definitions['Block'] = ['type' => 'object'];
        })]);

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
        $toolbox = new TypeToolbox([
            'page_create' => $this->createLazyTool('page_create', ['description' => "Creates a page.\n"]),
            'page_delete' => $this->createLazyTool('page_delete'),
        ]);

        [$create, $delete] = $toolbox->getTools();
        $this->assertEquals('Creates a page. The parameters are only summarized here: call tool_schema with name "page_create" for the full JSON schema before calling this tool.', $create->getDescription());
        $this->assertStringStartsWith('page_delete The parameters', $delete->getDescription(), 'Falls back to the name');
    }
}
