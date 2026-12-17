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

use Doctrine\ORM\EntityRepository;
use Enhavo\Bundle\ApiBundle\Documentation\Model\Schema;
use Enhavo\Bundle\FrameworkBundle\Tool\Tool;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolTypeInterface;
use Enhavo\Bundle\FrameworkBundle\Tool\Type\BaseToolType;
use Enhavo\Bundle\ResourceBundle\Authorization\Permission;
use Enhavo\Bundle\ResourceBundle\Form\FormDescriberInterface;
use Enhavo\Bundle\ResourceBundle\Form\FormNormalizerInterface;
use Enhavo\Bundle\ResourceBundle\Input\Input;
use Enhavo\Bundle\ResourceBundle\Input\InputFactory;
use Enhavo\Bundle\ResourceBundle\Resource\ResourceManager;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

trait ResourceToolTypeTestTrait
{
    private Input|MockObject $input;
    private InputFactory|MockObject $inputFactory;
    private ResourceManager|MockObject $resourceManager;
    private EntityRepository|MockObject $repository;
    private AuthorizationCheckerInterface|MockObject $authorizationChecker;
    private FormNormalizerInterface|MockObject $formErrorNormalizer;
    private FormInterface|MockObject $form;
    private FormDescriberInterface $formDescriber;

    protected function setUp(): void
    {
        $this->input = $this->createMock(Input::class);
        $this->input->method('getResourceName')->willReturn('app.foo');
        $this->input->method('getPermission')->willReturnCallback(fn (string $action) => new Permission('app.foo', $action));
        $this->input->method('getViewData')->willReturnCallback(fn (ToolFoo $resource, array $context) => array_intersect_key(
            ['resource' => ['id' => $resource->id, 'title' => $resource->title], 'actions' => []],
            array_flip($context['fields'] ?? ['resource', 'actions'])
        ));

        $this->inputFactory = $this->createMock(InputFactory::class);
        $this->inputFactory->method('create')->with('app.foo')->willReturn($this->input);

        $this->repository = $this->createMock(EntityRepository::class);
        $this->resourceManager = $this->createMock(ResourceManager::class);
        $this->resourceManager->method('getRepository')->with('app.foo')->willReturn($this->repository);

        $this->authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $this->formErrorNormalizer = $this->createMock(FormNormalizerInterface::class);

        $this->form = $this->createMock(FormInterface::class);

        // describes every form like a page: a title, a nullable choice and blocks with a shared schema
        $this->formDescriber = new class implements FormDescriberInterface {
            public function describe(FormInterface $form, Schema $schema): void
            {
                $components = $schema->getDocumentation()->components();
                $components->schema('TextBlockType')->object()->property('text', 'string')->contentMediaType('text/html');

                $object = $schema->object();
                $object->property('title', 'string');
                $object->property('special', 'string')->nullable()->enum(['imprint', 'privacy']);
                $object->property('route', 'schema');
                $object->property('blocks', 'array')->items()->ref($components->ref('TextBlockType'));
            }
        };
    }

    /**
     * Wraps the type into a tool container like the ToolManager does
     */
    private function createTool(ToolTypeInterface $type, array $options = []): Tool
    {
        $type->setParent($base = new BaseToolType());

        return new Tool($type, [$base], array_merge(['input' => 'app.foo'], $options), 'foo_tool');
    }

    private function givenGranted(bool $granted): void
    {
        $this->authorizationChecker->method('isGranted')->willReturn($granted);
    }

    /**
     * The form mock writes the submitted data onto the resource, like a real form would
     */
    private function givenForm(ToolFoo $resource, bool $valid): void
    {
        $this->input->method('createForm')->with($this->identicalTo($resource), ['form_options' => ['csrf_protection' => false]])->willReturn($this->form);
        $this->form->method('submit')->willReturnCallback(function (array $data) use ($resource) {
            foreach ($data as $key => $value) {
                $resource->$key = $value;
            }

            return $this->form;
        });
        $this->form->method('isValid')->willReturn($valid);
    }
}
