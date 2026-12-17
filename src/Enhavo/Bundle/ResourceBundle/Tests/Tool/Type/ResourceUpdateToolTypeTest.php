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

use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\FrameworkBundle\Tool\Context;
use Enhavo\Bundle\FrameworkBundle\Tool\Tool;
use Enhavo\Bundle\ResourceBundle\Authorization\Permission;
use Enhavo\Bundle\ResourceBundle\Tool\Type\ResourceUpdateToolType;
use PHPUnit\Framework\TestCase;

class ResourceUpdateToolTypeTest extends TestCase
{
    use ResourceToolTypeTestTrait;

    private function createInstance(array $options = []): Tool
    {
        return $this->createTool(new ResourceUpdateToolType($this->inputFactory, $this->resourceManager, $this->authorizationChecker, $this->formErrorNormalizer, $this->formDescriber), $options);
    }

    private function givenResource(int $id, string $title, string $text): ToolFoo
    {
        $resource = new ToolFoo($id, $title, $text);
        $this->repository->method('find')->willReturnCallback(fn ($findId) => $findId === $id ? $resource : null);

        return $resource;
    }

    public function testUpdate()
    {
        $resource = $this->givenResource(5, 'Old', 'Text');
        $this->givenGranted(true);
        $this->givenForm($resource, true);

        $this->input->expects($this->once())->method('setResource')->with($this->identicalTo($resource));
        $this->form->expects($this->once())->method('submit')->with(['title' => 'New'], false);
        $this->resourceManager->expects($this->once())->method('save')->with($this->identicalTo($resource));

        $result = $this->createInstance()->execute(['id' => 5, 'data' => ['title' => 'New']]);

        $this->assertEquals(['success' => true, 'id' => 5, 'resource' => ['id' => 5, 'title' => 'New']], $result);
        $this->assertEquals('Text', $resource->text, 'Fields not submitted must stay unchanged');
    }

    public function testUpdateWithNumericStringId()
    {
        $resource = $this->givenResource(5, 'Old', 'Text');
        $this->givenGranted(true);
        $this->givenForm($resource, true);

        $result = $this->createInstance()->execute(['id' => '5', 'data' => ['title' => 'New']]);

        $this->assertTrue($result['success']);
    }

    public function testUpdateSetsContext()
    {
        $resource = $this->givenResource(5, 'Old', 'Text');
        $this->givenGranted(true);
        $this->givenForm($resource, true);

        $context = new Context();
        $type = new ResourceUpdateToolType($this->inputFactory, $this->resourceManager, $this->authorizationChecker, $this->formErrorNormalizer, $this->formDescriber);
        $options = $this->createTool($type)->getOptions();       // resolved like the ToolManager does
        $type->execute($options, ['id' => 5, 'data' => ['title' => 'New']], new Data(), $context);

        $this->assertSame($this->form, $context->get('form'));
        $this->assertSame($resource, $context->get('resource'));
    }

    public function testUpdateChecksPermissionOnResource()
    {
        $resource = $this->givenResource(5, 'Old', 'Text');
        $this->givenForm($resource, true);

        $this->authorizationChecker->expects($this->once())->method('isGranted')
            ->with($this->equalTo(new Permission('app.foo', Permission::UPDATE)), $this->identicalTo($resource))
            ->willReturn(true);

        $this->createInstance()->execute(['id' => 5, 'data' => ['title' => 'New']]);
    }

    public function testUpdateChecksPermissionOptionOnResource()
    {
        $resource = $this->givenResource(5, 'Old', 'Text');
        $this->givenForm($resource, true);

        $this->authorizationChecker->expects($this->once())->method('isGranted')
            ->with('ROLE_AI', $this->identicalTo($resource))
            ->willReturn(true);

        $this->createInstance(['permission' => 'ROLE_AI'])->execute(['id' => 5, 'data' => ['title' => 'New']]);
    }

    public function testUpdateInvalid()
    {
        $resource = $this->givenResource(5, 'Old', 'Text');
        $this->givenGranted(true);
        $this->givenForm($resource, false);
        $this->formErrorNormalizer->method('normalize')->with($this->form)->willReturn(['title' => ['Too long']]);

        $this->resourceManager->expects($this->never())->method('save');

        $result = $this->createInstance()->execute(['id' => 5, 'data' => ['title' => 'x']]);

        $this->assertEquals(['success' => false, 'errors' => ['title' => ['Too long']]], $result);
    }

    public function testUpdateNotFound()
    {
        $this->givenResource(5, 'Old', 'Text');
        $this->givenGranted(true);

        $this->form->expects($this->never())->method('submit');
        $this->resourceManager->expects($this->never())->method('save');

        $result = $this->createInstance()->execute(['id' => 6, 'data' => ['title' => 'x']]);

        $this->assertEquals(['success' => false, 'error' => 'Resource with id "6" not found'], $result);
    }

    public function testUpdateAccessDenied()
    {
        $this->givenResource(5, 'Old', 'Text');
        $this->givenGranted(false);

        $this->form->expects($this->never())->method('submit');
        $this->resourceManager->expects($this->never())->method('save');

        $result = $this->createInstance()->execute(['id' => 5, 'data' => ['title' => 'x']]);

        $this->assertEquals(['success' => false, 'error' => 'Access denied'], $result);
    }

    public function testUpdateInvalidArguments()
    {
        $this->givenGranted(true);
        $this->repository->expects($this->never())->method('find');

        $this->assertEquals(
            ['success' => false, 'error' => 'Argument "id" is missing or not an integer'],
            $this->createInstance()->execute(['id' => 'abc', 'data' => []])
        );
        $this->assertEquals(
            ['success' => false, 'error' => 'Argument "data" is missing or not an object'],
            $this->createInstance()->execute(['id' => 5])
        );
    }

    public function testDescribe()
    {
        $this->input->method('createResource')->willReturn(new ToolFoo());
        $this->input->method('createForm')->willReturn($this->form);

        $parameters = $this->createInstance()->getDefinition()->getParameters();

        $this->assertEquals(['id', 'data'], $parameters['required']);
        $properties = (array) $parameters['properties'];
        $this->assertEquals('integer', $properties['id']['type']);
        $this->assertEquals('Form values to change, keyed by form field. Fields not given stay unchanged', $properties['data']['description']);
        $this->assertEquals(['type' => 'string'], $properties['data']['properties']['title']);
    }

    public function testPermissionFromInput()
    {
        $this->assertEquals(new Permission('app.foo', Permission::UPDATE), $this->createInstance()->getPermission());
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
