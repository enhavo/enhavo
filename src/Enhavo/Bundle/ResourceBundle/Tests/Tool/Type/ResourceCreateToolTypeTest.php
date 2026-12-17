<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Tests\Tool\Type;

use Enhavo\Bundle\FrameworkBundle\Tool\Tool;
use Enhavo\Bundle\FrameworkBundle\Tool\Type\BaseToolType;
use Enhavo\Bundle\ResourceBundle\Authorization\Permission;
use Enhavo\Bundle\ResourceBundle\Tool\Type\ResourceCreateToolType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

class ResourceCreateToolTypeTest extends TestCase
{
    use ResourceToolTypeTestTrait;

    private function createInstance(array $options = []): Tool
    {
        return $this->createTool(new ResourceCreateToolType($this->inputFactory, $this->resourceManager, $this->formErrorNormalizer, $this->formDescriber), $options);
    }

    public function testCreate()
    {
        $resource = new ToolFoo();
        $this->input->method('createResource')->willReturn($resource);
        $this->givenForm($resource, true);

        $this->form->expects($this->once())->method('submit')->with(['title' => 'New'], false);
        $this->resourceManager->expects($this->once())->method('save')->with($this->identicalTo($resource))
            ->willReturnCallback(fn (ToolFoo $resource) => $resource->id = 7);

        $result = $this->createInstance()->execute(['data' => ['title' => 'New']]);

        $this->assertEquals(['success' => true, 'id' => 7, 'resource' => ['id' => 7, 'title' => 'New']], $result);
    }

    public function testCreateInvalid()
    {
        $resource = new ToolFoo();
        $this->input->method('createResource')->willReturn($resource);
        $this->givenForm($resource, false);
        $this->formErrorNormalizer->method('normalize')->with($this->form)->willReturn(['title' => ['Too long']]);

        $this->resourceManager->expects($this->never())->method('save');

        $result = $this->createInstance()->execute(['data' => ['title' => 'x']]);

        $this->assertEquals(['success' => false, 'errors' => ['title' => ['Too long']]], $result);
    }

    public function testCreateMissingData()
    {
        $this->input->expects($this->never())->method('createResource');

        $result = $this->createInstance()->execute(['title' => 'New']);

        $this->assertEquals(['success' => false, 'error' => 'Argument "data" is missing or not an object'], $result);
    }

    public function testCreateWithoutForm()
    {
        $this->input->method('createResource')->willReturn(new ToolFoo());
        $this->input->method('createForm')->willReturn(null);

        $this->expectException(\LogicException::class);

        $this->createInstance()->execute(['data' => ['title' => 'New']]);
    }

    public function testInputOptionRequired()
    {
        $this->expectException(MissingOptionsException::class);

        new Tool(new ResourceCreateToolType($this->inputFactory, $this->resourceManager, $this->formErrorNormalizer, $this->formDescriber), [new BaseToolType()], [], 'foo_tool');
    }

    public function testDescribe()
    {
        $this->input->method('createResource')->willReturn(new ToolFoo());
        $this->input->method('createForm')->with($this->isInstanceOf(ToolFoo::class), ['form_options' => ['csrf_protection' => false]])->willReturn($this->form);

        $definition = $this->createInstance(['description' => 'Creates a foo'])->getDefinition();

        $this->assertEquals('foo_tool', $definition->name);
        $this->assertEquals('Creates a foo', $definition->description);

        $parameters = $definition->getParameters();
        $this->assertEquals(['data'], $parameters['required']);
        $data = ((array) $parameters['properties'])['data'];
        $this->assertEquals('object', $data['type']);
        $this->assertEquals(['type' => 'string'], $data['properties']['title'], 'The data schema comes from the form');
        $this->assertEquals('Form values of the new resource, keyed by form field', $data['description']);
    }

    public function testDescribedSchemaIsJsonSchema()
    {
        $this->input->method('createResource')->willReturn(new ToolFoo());
        $this->input->method('createForm')->willReturn($this->form);

        $json = json_encode($this->createInstance()->getDefinition()->getParameters());
        $parameters = json_decode($json, true);
        $data = $parameters['properties']['data'];

        $this->assertStringNotContainsString('#/components/schemas/', $json);
        $this->assertStringNotContainsString('nullable', $json);
        $this->assertEquals(['#/$defs/TextBlockType'], [$data['properties']['blocks']['items']['$ref']]);
        $this->assertEquals(['TextBlockType'], array_keys($parameters['$defs']));
        $this->assertEquals(['type' => 'string', 'contentMediaType' => 'text/html'], $parameters['$defs']['TextBlockType']['properties']['text']);
        $this->assertEquals(['type' => ['string', 'null'], 'enum' => ['imprint', 'privacy', null]], $data['properties']['special']);
        $this->assertStringContainsString('"route":{}', $json, 'An empty schema stays a JSON object');
    }

    public function testDescribeWithoutForm()
    {
        $this->input->method('createResource')->willReturn(new ToolFoo());
        $this->input->method('createForm')->willReturn(null);

        $data = ((array) $this->createInstance()->getDefinition()->getParameters()['properties'])['data'];

        $this->assertEquals(['type' => 'object', 'description' => 'Form values of the new resource, keyed by form field'], $data);
    }

    public function testPermissionFromInput()
    {
        $this->assertEquals(new Permission('app.foo', Permission::CREATE), $this->createInstance()->getPermission());
    }

    public function testPermissionOptionTakesPrecedence()
    {
        $this->assertEquals('ROLE_AI', $this->createInstance(['permission' => 'ROLE_AI'])->getPermission());
    }

    public function testSchemaIsLazy()
    {
        $this->input->method('createResource')->willReturn(new ToolFoo());
        $this->input->method('createForm')->willReturn($this->form);

        $this->assertTrue($this->createInstance()->getDefinition()->lazySchema, 'The form schema is only sent when the agent asks for it');
    }
}
