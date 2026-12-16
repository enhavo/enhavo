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

use Enhavo\Bundle\FrameworkBundle\Tool\Context;
use Enhavo\Bundle\FrameworkBundle\Tool\Tool;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolDefinition;
use Enhavo\Bundle\FrameworkBundle\Tool\Type\BaseToolType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\UndefinedOptionsException;

class ToolTest extends TestCase
{
    private function createTool(array $options = [], array $extensions = [], ?TestToolType $type = null): Tool
    {
        // the Registry sets the parent when it creates a type
        $type ??= new TestToolType();
        $base = new BaseToolType();
        $type->setParent($base);

        return new Tool($type, [$base], $options, 'test_tool', $extensions);
    }

    public function testExecuteOrder()
    {
        $result = $this->createTool(['greeting' => 'Hi'], [new TestToolTypeExtension()])->execute(['name' => 'Peter']);

        $this->assertEquals([
            'message' => 'Hi Peter',
            'order' => ['type', 'extension'],
            'context_name' => 'Peter',
        ], $result);
    }

    public function testContextData()
    {
        $context = new Context();

        $this->assertFalse($context->has('form'));
        $this->assertEquals('default', $context->get('form', 'default'));

        $context->set('form', null);
        $this->assertTrue($context->has('form'), 'A null value is still set');
        $this->assertNull($context->get('form', 'default'));

        $context->set('resource', 'foo');
        $this->assertEquals(['form' => null, 'resource' => 'foo'], $context->getData());
    }

    public function testStopSkipsExtensions()
    {
        $type = new TestToolType();
        $type->stop = true;

        $result = $this->createTool([], [new TestToolTypeExtension()], $type)->execute(['name' => 'Peter']);

        $this->assertEquals(['type'], $result['order']);
    }

    public function testOptionsResolved()
    {
        $tool = $this->createTool();

        $this->assertEquals([
            'description' => null,
            'groups' => true,
            'permission' => null,
            'enabled' => true,
            'greeting' => 'Hello',
        ], $tool->getOptions());
        $this->assertEquals('test_tool', $tool->getName());
    }

    public function testValueGettersComeFromBaseType()
    {
        $tool = $this->createTool(['groups' => ['admin'], 'permission' => 'ROLE_ADMIN', 'enabled' => false]);

        $this->assertEquals(['admin'], $tool->getGroups());
        $this->assertEquals('ROLE_ADMIN', $tool->getPermission());
        $this->assertFalse($tool->isEnabled());
    }

    public function testValueGetterOverriddenByType()
    {
        $type = new TestToolType();
        $type->permission = 'ROLE_GREETER';

        $this->assertEquals('ROLE_GREETER', $this->createTool([], [], $type)->getPermission());
    }

    public function testUndefinedOption()
    {
        $this->expectException(UndefinedOptionsException::class);

        $this->createTool(['foo' => 'bar']);
    }

    public function testDefinition()
    {
        $definition = $this->createTool(['description' => 'Greets someone'], [new TestToolTypeExtension()])->getDefinition();

        $this->assertEquals('test_tool', $definition->name);
        $this->assertEquals('Greets someone', $definition->description);

        $parameters = $definition->getParameters();
        $this->assertEquals('object', $parameters['type']);
        $this->assertEquals(['name'], $parameters['required']);
        $this->assertEquals(['name', 'loud'], array_keys((array) $parameters['properties']));
    }

    public function testEmptyDefinitionParametersEncodeAsObject()
    {
        $definition = new ToolDefinition('empty');

        $this->assertEquals('{"type":"object","properties":{}}', json_encode($definition->getParameters()));
    }

    public function testDefinitionParameterRequiredChange()
    {
        $definition = new ToolDefinition('test');
        $definition->addParameter('name', ['type' => 'string']);
        $definition->addParameter('name', ['type' => 'string'], false);

        $this->assertArrayNotHasKey('required', $definition->getParameters());

        $definition->addParameter('id', ['type' => 'integer']);
        $definition->removeParameter('id');

        $this->assertEquals(['name'], array_keys((array) $definition->getParameters()['properties']));
    }

    public function testDefinitionWithSharedSchemas()
    {
        $definition = new ToolDefinition('test');
        $definition->addParameter('block', ['$ref' => '#/$defs/TextBlock']);
        $definition->definitions['TextBlock'] = ['type' => 'object', 'properties' => ['text' => ['type' => 'string']]];

        $parameters = $definition->getParameters();
        $this->assertEquals(['TextBlock'], array_keys($parameters['$defs']));
        $this->assertEquals('#/$defs/TextBlock', ((array) $parameters['properties'])['block']['$ref']);
        $this->assertArrayNotHasKey('$defs', (new ToolDefinition('empty'))->getParameters());
    }

    public function testLazySchemaIsOffByDefault()
    {
        $this->assertFalse((new ToolDefinition('page_create'))->lazySchema);
    }
}
