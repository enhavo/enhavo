<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\AiBundle\Tests\Endpoint\Type;

use Enhavo\Bundle\AiBundle\Entity\Message;
use Enhavo\Bundle\AiBundle\Tests\Mock\FakeAgent;
use Enhavo\Bundle\AiBundle\Tests\Mock\FakeAgentFactory;
use Enhavo\Bundle\ResourceBundle\Factory\FactoryInterface;
use Enhavo\Bundle\ResourceBundle\Repository\EntityRepository;
use Enhavo\Bundle\ResourceBundle\Resource\Metadata;
use Enhavo\Bundle\ResourceBundle\Resource\ResourceManager;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\ConstraintViolationList;

trait MessageEndpointTestTrait
{
    use SerializerTestTrait;

    private ResourceManager|MockObject $resourceManager;
    private EntityRepository|MockObject $repository;
    private ConstraintViolationList $violations;

    protected function setUp(): void
    {
        $this->repository = $this->getMockBuilder(EntityRepository::class)->disableOriginalConstructor()->getMock();

        $factory = $this->getMockBuilder(FactoryInterface::class)->getMock();
        $factory->method('createNew')->willReturnCallback(fn () => new Message());

        $this->resourceManager = $this->getMockBuilder(ResourceManager::class)->disableOriginalConstructor()->getMock();
        $this->resourceManager->method('getRepository')->with('enhavo_ai.session')->willReturn($this->repository);
        $this->resourceManager->method('getFactory')->with('enhavo_ai.message')->willReturn($factory);
        $this->resourceManager->method('getMetadata')->with('enhavo_ai.message')->willReturn(new Metadata('enhavo_ai.message', ['classes' => ['model' => Message::class]]));
        $this->violations = new ConstraintViolationList();
        $this->resourceManager->method('validate')->willReturnCallback(fn () => $this->violations);
    }

    private function createAgentFactory(FakeAgent $agent): FakeAgentFactory
    {
        return new FakeAgentFactory($agent);
    }

    private function createRequest(array $payload): Request
    {
        return new Request([], [], ['id' => 1], [], [], ['REQUEST_METHOD' => 'POST', 'CONTENT_TYPE' => 'application/json'], json_encode($payload));
    }
}
