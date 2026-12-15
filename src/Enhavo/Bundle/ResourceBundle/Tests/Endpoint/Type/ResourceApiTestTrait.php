<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Tests\Endpoint\Type;

use Enhavo\Bundle\ApiBundle\Endpoint\AbstractEndpointType;
use Enhavo\Bundle\ResourceBundle\Factory\FactoryInterface;
use Enhavo\Bundle\ResourceBundle\Repository\EntityRepository;
use Enhavo\Bundle\ResourceBundle\Resource\Metadata;
use Enhavo\Bundle\ResourceBundle\Resource\ResourceManager;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Serializer\Mapping\Factory\ClassMetadataFactory;
use Symfony\Component\Serializer\Mapping\Loader\AttributeLoader;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Validator\ConstraintViolationList;

trait ResourceApiTestTrait
{
    private const OPTIONS = [
        'resource' => 'app.foo',
        'groups' => ['endpoint'],
        'populate_groups' => ['endpoint.populate'],
        'permission' => null,
    ];

    private ResourceManager|MockObject $resourceManager;
    private EntityRepository|MockObject $repository;
    private ?ResourceApiFoo $resource = null;
    private ConstraintViolationList $violations;
    private bool $granted = true;
    private ClassMetadataFactory $classMetadataFactory;

    protected function setUp(): void
    {
        $this->violations = new ConstraintViolationList();
        $this->classMetadataFactory = new ClassMetadataFactory(new AttributeLoader());

        $factory = $this->getMockBuilder(FactoryInterface::class)->getMock();
        $factory->method('createNew')->willReturnCallback(fn () => $this->resource = new ResourceApiFoo());

        $this->repository = $this->getMockBuilder(EntityRepository::class)->disableOriginalConstructor()->getMock();

        $this->resourceManager = $this->getMockBuilder(ResourceManager::class)->disableOriginalConstructor()->getMock();
        $this->resourceManager->method('getFactory')->with('app.foo')->willReturn($factory);
        $this->resourceManager->method('getRepository')->with('app.foo')->willReturn($this->repository);
        $this->resourceManager->method('getMetadata')->with('app.foo')->willReturn(new Metadata('app.foo', ['classes' => ['model' => ResourceApiFoo::class]]));
        $this->resourceManager->method('validate')->willReturnCallback(fn () => $this->violations);
    }

    private function enhance(AbstractEndpointType $type): AbstractEndpointType
    {
        $authorizationChecker = $this->getMockBuilder(AuthorizationCheckerInterface::class)->getMock();
        $authorizationChecker->method('isGranted')->willReturnCallback(fn () => $this->granted);

        $container = new Container();
        $container->set('serializer', new Serializer([new ObjectNormalizer($this->classMetadataFactory)]));
        $container->set('security.authorization_checker', $authorizationChecker);
        $type->setContainer($container);

        return $type;
    }

    private function givenResource(int $id, string $title): ResourceApiFoo
    {
        $resource = new ResourceApiFoo();
        $resource->id = $id;
        $resource->title = $title;
        $this->repository->method('find')->willReturnCallback(fn ($value) => $value == $id ? $resource : null);

        return $resource;
    }

    private function createRequest(array $payload = [], array $attributes = []): Request
    {
        return new Request([], [], $attributes, [], [], ['REQUEST_METHOD' => 'POST', 'CONTENT_TYPE' => 'application/json'], json_encode($payload));
    }
}
