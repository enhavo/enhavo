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
use Enhavo\Bundle\FrameworkBundle\Tool\Type\BaseToolType;
use Enhavo\Bundle\FrameworkBundle\Tool\TypeToolbox;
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

        $toolbox = new TypeToolbox(['greet' => $this->createTool('greet')], logger: new NullLogger(), eventDispatcher: $dispatcher);
        $toolbox->execute(new ToolCall('call_1', 'greet', ['name' => 'Peter']));

        $this->assertEquals(['requested', 'succeeded'], $events);
    }

    public function testDeniedByEvent()
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(ToolCallRequested::class, fn (ToolCallRequested $event) => $event->deny('Not now'));

        $toolbox = new TypeToolbox(['greet' => $this->createTool('greet')], logger: new NullLogger(), eventDispatcher: $dispatcher);
        $result = $toolbox->execute(new ToolCall('call_1', 'greet', ['name' => 'Peter']));

        $this->assertEquals('Not now', $result->getResult());
    }

    public function testSchemaToolOnlyWithMetadata()
    {
        $toolbox = new TypeToolbox(['greet' => $this->createTool('greet')]);

        // without metadata of the ToolManager the schema tool is not offered, so it can not be called
        $this->expectException(ToolNotFoundException::class);

        $toolbox->execute(new ToolCall('call_1', TypeToolbox::SCHEMA_TOOL, ['name' => 'greet']));
    }

    public function testGivenMetadataIsUsed()
    {
        $metadata = [new \Symfony\AI\Platform\Tool\Tool(new \Symfony\AI\Platform\Tool\ExecutionReference(Tool::class, 'execute'), 'greet', 'Short', ['type' => 'object'])];
        $toolbox = new TypeToolbox(['greet' => $this->createTool('greet')], $metadata);

        $this->assertSame($metadata, $toolbox->getTools());
        $this->assertEquals('Hello Peter', $toolbox->execute(new ToolCall('call_1', 'greet', ['name' => 'Peter']))->getResult()['message'], 'The tool still gets the full arguments');
    }
}
