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

use Enhavo\Bundle\AiBundle\Endpoint\Type\MessageAddEndpointType;
use Enhavo\Bundle\AiBundle\Entity\Session;
use Enhavo\Bundle\AiBundle\Model\MessageInterface;
use Enhavo\Bundle\AiBundle\Tests\Mock\FakeAgent;
use Enhavo\Bundle\AiBundle\Tests\Mock\FakeAgentFactory;
use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\ApiBundle\Endpoint\Context;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Platform\Message\AssistantMessage;
use Symfony\AI\Platform\Message\UserMessage;
use Symfony\AI\Platform\Result\TextResult;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Validator\ConstraintViolation;

class MessageAddEndpointTypeTest extends TestCase
{
    use MessageEndpointTestTrait;

    private const OPTIONS = ['agent_options' => []];

    private function createInstance(FakeAgent|FakeAgentFactory $agent): MessageAddEndpointType
    {
        $factory = $agent instanceof FakeAgentFactory ? $agent : $this->createAgentFactory($agent);
        $instance = new MessageAddEndpointType($this->resourceManager, $factory);
        $this->enhanceSerializer($instance);

        return $instance;
    }

    public function testAddMessage()
    {
        $session = new Session();
        $this->repository->method('find')->with(1)->willReturn($session);
        $this->resourceManager->expects($this->exactly(2))->method('save')->with($this->identicalTo($session));
        $agent = new FakeAgent(new TextResult('Hi there'));

        $request = $this->createRequest(['content' => 'Hello', 'role' => 'assistant', 'id' => 99]);
        $data = new Data();
        $this->createInstance($agent)->handleRequest(self::OPTIONS, $request, $data, new Context($request));

        $this->assertCount(2, $session->messages);
        $message = $session->messages->first();
        $this->assertSame($session, $message->session);
        $this->assertEquals(MessageInterface::ROLE_USER, $message->role);
        $this->assertEquals('Hello', $message->content);
        $this->assertNull($message->id);
        $this->assertEquals('Hello', $data['message']['content']);
        $this->assertEqualsCanonicalizing(['id', 'role', 'content', 'reasoning', 'model', 'createdAt'], array_keys($data['message']));

        $this->assertEquals(MessageInterface::ROLE_ASSISTANT, $data['reply']['role']);
        $this->assertEquals('Hi there', $data['reply']['content']);
    }

    public function testSendsSessionHistory()
    {
        $session = new Session();
        $this->repository->method('find')->willReturn($session);
        $agent = new FakeAgent(new TextResult('First answer'), new TextResult('Second answer'));
        $instance = $this->createInstance($agent);

        foreach (['First', 'Second'] as $content) {
            $request = $this->createRequest(['content' => $content]);
            $instance->handleRequest(self::OPTIONS, $request, new Data(), new Context($request));
        }

        $messages = $agent->calls[1]['input']->getMessages();
        $this->assertCount(3, $messages);
        $this->assertInstanceOf(UserMessage::class, $messages[0]);
        $this->assertInstanceOf(AssistantMessage::class, $messages[1]);
        $this->assertEquals('First answer', $messages[1]->asText());
        $this->assertInstanceOf(UserMessage::class, $messages[2]);
        $this->assertCount(4, $session->messages);
    }

    public function testInvalidMessage()
    {
        $session = new Session();
        $this->repository->method('find')->willReturn($session);
        $this->violations->add(new ConstraintViolation('This value should not be blank.', null, [], null, 'content', ''));
        $this->resourceManager->expects($this->never())->method('save');
        $agent = new FakeAgent(new TextResult('unused'));

        $request = $this->createRequest(['content' => '']);
        $data = new Data();
        $context = new Context($request);
        $this->createInstance($agent)->handleRequest(self::OPTIONS, $request, $data, $context);

        $this->assertEquals(400, $context->getStatusCode());
        $this->assertEquals([['property' => 'content', 'message' => 'This value should not be blank.']], $data['errors']);
        $this->assertCount(0, $session->messages);
        $this->assertCount(0, $agent->calls);
    }

    public function testSessionNotFound()
    {
        $this->repository->method('find')->willReturn(null);

        $this->expectException(NotFoundHttpException::class);

        $request = $this->createRequest(['content' => 'Hello']);
        $this->createInstance(new FakeAgent())->handleRequest(self::OPTIONS, $request, new Data(), new Context($request));
    }

    public function testCreatesTheAgentOfTheSessionWithTheAgentOptions()
    {
        $session = new Session();
        $session->agent = 'editor';
        $this->repository->method('find')->willReturn($session);
        $factory = $this->createAgentFactory(new FakeAgent(new TextResult('Done')));

        $request = $this->createRequest(['content' => 'Create a page']);
        $this->createInstance($factory)->handleRequest(['agent_options' => ['tools' => true]], $request, new Data(), new Context($request));

        $this->assertEquals([['name' => 'editor', 'options' => ['tools' => true]]], $factory->creates);
    }
}
